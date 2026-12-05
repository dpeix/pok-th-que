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

    /** @var array<string, array<mixed>|null> evolution chains by URL, null when the chain could not be read */
    private array $chains = [];

    /** @var array<string, array{fr: ?string, en: ?string}|null> item names by URL, null when the item could not be read */
    private array $itemNames = [];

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
        $this->chains = [];
        $this->itemNames = [];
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

            $pokemons = $this->api->fetchAll($pokemonUrls);
            /** @var array<int, array<mixed>> $validSpecies */
            $validSpecies = array_intersect_key($speciesList, $pokemonUrls);
            $this->loadEvolutionChains($validSpecies, $result);

            $evolutionDetails = [];
            foreach ($validSpecies as $key => $species) {
                $evolutionDetails[$key] = $this->evolutionDetail($species);
            }
            $this->loadItemNames(array_filter($evolutionDetails), $result);

            foreach ($pokemons as $key => $pokemon) {
                if ($pokemon instanceof ExceptionInterface) {
                    $result->addError(\sprintf('Pokémon %s: %s', $pokemonUrls[$key], $pokemon->getMessage()));
                    continue;
                }
                $this->save($validSpecies[$key], $pokemon, $evolutionDetails[$key], $result);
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
     * @param array<mixed>      $species
     * @param array<mixed>      $pokemon
     * @param array<mixed>|null $evolutionDetail the raw PokeAPI detail of the evolution into this species
     */
    private function save(array $species, array $pokemon, ?array $evolutionDetail, ImportResult $result): void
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

        $nameEn = PokeApiData::name($species, 'en') ?? $species['name'];

        $stats = [];
        foreach ($pokemon['stats'] ?? [] as $stat) {
            $stats[$stat['stat']['name']] = (int) $stat['base_stat'];
        }

        $entity->update(
            slug: $species['name'],
            nameFr: PokeApiData::name($species, 'fr') ?? $nameEn,
            nameEn: $nameEn,
            generation: isset($species['generation']['url']) ? PokeApiData::idFromUrl($species['generation']['url']) : null,
            height: $pokemon['height'] ?? null,
            weight: $pokemon['weight'] ?? null,
            types: array_map(static fn (array $type): string => $type['type']['name'], $pokemon['types'] ?? []),
            stats: $stats,
            spriteUrl: $pokemon['sprites']['front_default'] ?? null,
            artworkUrl: $pokemon['sprites']['other']['official-artwork']['front_default'] ?? null,
        );

        $entity->updateDetails(
            genusFr: PokeApiData::localized($species['genera'] ?? [], 'fr', 'genus'),
            genusEn: PokeApiData::localized($species['genera'] ?? [], 'en', 'genus'),
            descriptions: self::descriptions($species),
            learnset: self::learnset($pokemon),
        );

        $chainUrl = $species['evolution_chain']['url'] ?? null;
        if (null !== $chainUrl && null !== ($this->chains[$chainUrl] ?? null)) {
            $entity->updateEvolution(
                PokeApiData::idFromUrl($chainUrl),
                isset($species['evolves_from_species']['url']) ? PokeApiData::idFromUrl($species['evolves_from_species']['url']) : null,
                null === $evolutionDetail ? null : $this->evolutionCondition($evolutionDetail),
            );
        }
    }

    /**
     * Fetches the evolution chains of the species that are not read yet: species of one family share a chain.
     *
     * @param array<array-key, array<mixed>> $speciesList
     */
    private function loadEvolutionChains(array $speciesList, ImportResult $result): void
    {
        $urls = [];
        foreach ($speciesList as $species) {
            $url = $species['evolution_chain']['url'] ?? null;
            if (null !== $url && !\array_key_exists($url, $this->chains)) {
                $urls[$url] = $url;
            }
        }

        foreach ($this->api->fetchAll($urls) as $url => $chain) {
            if ($chain instanceof ExceptionInterface) {
                $result->addError(\sprintf('Evolution chain %s: %s', $url, $chain->getMessage()));
                $this->chains[$url] = null;
                continue;
            }
            $this->chains[$url] = $chain['chain'];
        }
    }

    /**
     * @param array<array-key, array<mixed>> $details raw evolution details
     */
    private function loadItemNames(array $details, ImportResult $result): void
    {
        $urls = [];
        foreach ($details as $detail) {
            foreach (['item', 'held_item'] as $field) {
                $url = $detail[$field]['url'] ?? null;
                if (null !== $url && !\array_key_exists($url, $this->itemNames)) {
                    $urls[$url] = $url;
                }
            }
        }

        foreach ($this->api->fetchAll($urls) as $url => $item) {
            if ($item instanceof ExceptionInterface) {
                $result->addError(\sprintf('Item %s: %s', $url, $item->getMessage()));
                $this->itemNames[$url] = null;
                continue;
            }
            $this->itemNames[$url] = ['fr' => PokeApiData::name($item, 'fr'), 'en' => PokeApiData::name($item, 'en')];
        }
    }

    /**
     * The detail of the evolution into this species, from its chain: the default one (the method of the latest
     * games), or else the last one.
     *
     * @param array<mixed> $species
     *
     * @return array<mixed>|null
     */
    private function evolutionDetail(array $species): ?array
    {
        $chain = $this->chains[$species['evolution_chain']['url'] ?? ''] ?? null;
        $node = null === $chain ? null : self::findChainNode($chain, $species['name']);
        $details = $node['evolution_details'] ?? [];
        if ([] === $details) {
            return null;
        }

        foreach ($details as $detail) {
            if (true === ($detail['is_default'] ?? false)) {
                return $detail;
            }
        }

        return $details[array_key_last($details)];
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<mixed>|null
     */
    private static function findChainNode(array $node, string $speciesSlug): ?array
    {
        if ($speciesSlug === $node['species']['name']) {
            return $node;
        }
        foreach ($node['evolves_to'] ?? [] as $child) {
            $found = self::findChainNode($child, $speciesSlug);
            if (null !== $found) {
                return $found;
            }
        }

        return null;
    }

    /**
     * Keeps the fields of the detail that are set, with resources replaced by their slugs, and adds the item names.
     *
     * @param array<mixed> $detail
     *
     * @return array<string, mixed>
     */
    private function evolutionCondition(array $detail): array
    {
        $condition = [];
        foreach ($detail as $field => $value) {
            if (null === $value || false === $value || '' === $value) {
                continue;
            }
            $condition[$field] = \is_array($value) && isset($value['name']) ? $value['name'] : $value;
        }

        foreach (['item', 'held_item'] as $field) {
            $name = $this->itemNames[$detail[$field]['url'] ?? ''] ?? null;
            if (null !== $name) {
                $condition[$field.'_name'] = $name;
            }
        }

        return $condition;
    }

    /**
     * @param array<mixed> $species
     *
     * @return array<string, array{fr: ?string, en: ?string}>
     */
    private static function descriptions(array $species): array
    {
        $descriptions = [];
        foreach ($species['flavor_text_entries'] ?? [] as $entry) {
            $language = $entry['language']['name'];
            if ('fr' !== $language && 'en' !== $language) {
                continue;
            }
            $version = $entry['version']['name'];
            $descriptions[$version] ??= ['fr' => null, 'en' => null];
            $descriptions[$version][$language] = PokeApiData::cleanText($entry['flavor_text']);
        }

        return $descriptions;
    }

    /**
     * @param array<mixed> $pokemon
     *
     * @return array<string, list<array{0: int, 1: string, 2: int}>>
     */
    private static function learnset(array $pokemon): array
    {
        $learnset = [];
        foreach ($pokemon['moves'] ?? [] as $move) {
            $moveId = PokeApiData::idFromUrl($move['move']['url']);
            foreach ($move['version_group_details'] as $detail) {
                $learnset[$detail['version_group']['name']][] = [
                    $moveId,
                    $detail['move_learn_method']['name'],
                    (int) $detail['level_learned_at'],
                ];
            }
        }

        return $learnset;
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
}
