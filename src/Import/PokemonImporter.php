<?php

namespace App\Import;

use App\Api\PokeApiClient;
use App\Entity\Pokemon;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

/**
 * Imports Pokémon species from PokeAPI, with the data of their default form.
 */
final class PokemonImporter
{
    /** Larger than the number of species, to list them all in one request. */
    public const int ALL_SPECIES = 100000;

    /** Concurrent requests: PokeAPI asks clients to limit the load they put on the service. */
    private const int BATCH_SIZE = 10;

    public function __construct(
        private readonly PokeApiClient $api,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * @param (callable(int $done, int $total): void)|null $onProgress
     *
     * @throws ExceptionInterface when the list of species cannot be read
     */
    public function import(?int $limit = null, int $offset = 0, ?callable $onProgress = null): ImportResult
    {
        $result = new ImportResult();
        $speciesUrls = $this->api->listSpeciesUrls($limit ?? self::ALL_SPECIES, $offset);
        $total = \count($speciesUrls);
        $done = 0;

        foreach (array_chunk($speciesUrls, self::BATCH_SIZE) as $batch) {
            $speciesList = $this->api->fetchAll($batch);

            $pokemonUrls = [];
            foreach ($speciesList as $key => $species) {
                if ($species instanceof ExceptionInterface) {
                    $result->addError(\sprintf('Species %s: %s', $batch[$key], $species->getMessage()));
                    continue;
                }
                $defaultUrl = self::defaultPokemonUrl($species);
                if (null === $defaultUrl) {
                    $result->addError(\sprintf('Species %s: no default form.', $batch[$key]));
                    continue;
                }
                $pokemonUrls[$key] = $defaultUrl;
            }

            foreach ($this->api->fetchAll($pokemonUrls) as $key => $pokemon) {
                if ($pokemon instanceof ExceptionInterface) {
                    $result->addError(\sprintf('Pokémon %s: %s', $pokemonUrls[$key], $pokemon->getMessage()));
                    continue;
                }
                /** @var array<mixed> $species checked above */
                $species = $speciesList[$key];
                $this->save($species, $pokemon, $result);
            }

            $this->em->flush();
            $this->em->clear();

            $done += \count($batch);
            if (null !== $onProgress) {
                $onProgress($done, $total);
            }
        }

        return $result;
    }

    /**
     * @param array<mixed> $species
     * @param array<mixed> $pokemon
     */
    private function save(array $species, array $pokemon, ImportResult $result): void
    {
        $id = (int) $species['id'];
        $entity = $this->em->find(Pokemon::class, $id);
        if (null === $entity) {
            $entity = new Pokemon($id, $species['name']);
            $this->em->persist($entity);
            $result->recordCreated($id);
        } else {
            $result->recordUpdated($id);
        }

        $nameEn = self::localizedName($species, 'en') ?? $species['name'];

        $stats = [];
        foreach ($pokemon['stats'] ?? [] as $stat) {
            $stats[$stat['stat']['name']] = (int) $stat['base_stat'];
        }

        $entity->update(
            slug: $species['name'],
            nameFr: self::localizedName($species, 'fr') ?? $nameEn,
            nameEn: $nameEn,
            generation: isset($species['generation']['url']) ? self::idFromUrl($species['generation']['url']) : null,
            height: $pokemon['height'] ?? null,
            weight: $pokemon['weight'] ?? null,
            types: array_map(static fn (array $type): string => $type['type']['name'], $pokemon['types'] ?? []),
            stats: $stats,
            spriteUrl: $pokemon['sprites']['front_default'] ?? null,
            artworkUrl: $pokemon['sprites']['other']['official-artwork']['front_default'] ?? null,
        );
    }

    /**
     * @param array<mixed> $species
     */
    private static function defaultPokemonUrl(array $species): ?string
    {
        foreach ($species['varieties'] ?? [] as $variety) {
            if (true === $variety['is_default']) {
                return $variety['pokemon']['url'];
            }
        }

        return null;
    }

    /**
     * @param array<mixed> $species
     */
    private static function localizedName(array $species, string $language): ?string
    {
        foreach ($species['names'] ?? [] as $name) {
            if ($language === $name['language']['name']) {
                return $name['name'];
            }
        }

        return null;
    }

    /** PokeAPI resource URLs end with the id: ".../generation/1/". */
    private static function idFromUrl(string $url): int
    {
        return (int) basename(rtrim($url, '/'));
    }
}
