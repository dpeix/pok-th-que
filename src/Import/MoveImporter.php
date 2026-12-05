<?php

namespace App\Import;

use App\Api\PokeApiClient;
use App\Entity\Move;
use App\Entity\VersionGroup;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

/**
 * Imports the version groups (with the names of their games) and the moves from PokeAPI.
 */
final class MoveImporter
{
    /** Larger than the number of resources of each kind, to list them in one request. */
    private const int ALL_VERSION_GROUPS = 1000;
    private const int ALL_MOVES = 10000;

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
     * @throws ExceptionInterface when a list of resources cannot be read
     */
    public function import(?callable $onProgress = null): ImportResult
    {
        $result = new ImportResult();
        $versionGroupUrls = $this->api->listUrls('version-group', self::ALL_VERSION_GROUPS);
        $moveUrls = $this->api->listUrls('move', self::ALL_MOVES);
        $total = \count($versionGroupUrls) + \count($moveUrls);
        $done = 0;

        foreach (array_chunk($versionGroupUrls, self::BATCH_SIZE) as $batch) {
            $this->importVersionGroups($batch, $result);
            $done += \count($batch);
            if (null !== $onProgress) {
                $onProgress($done, $total);
            }
        }

        foreach (array_chunk($moveUrls, self::BATCH_SIZE) as $batch) {
            $this->importMoves($batch, $result);
            $done += \count($batch);
            if (null !== $onProgress) {
                $onProgress($done, $total);
            }
        }

        return $result;
    }

    /**
     * @param list<string> $urls
     */
    private function importVersionGroups(array $urls, ImportResult $result): void
    {
        $groups = [];
        $versionUrls = [];
        foreach ($this->api->fetchAll($urls) as $key => $group) {
            if ($group instanceof ExceptionInterface) {
                $result->addError(\sprintf('Version group %s: %s', $urls[$key], $group->getMessage()));
                continue;
            }
            $groups[] = $group;
            foreach ($group['versions'] as $version) {
                $versionUrls[$version['url']] = $version['url'];
            }
        }

        $versions = $this->api->fetchAll($versionUrls);

        foreach ($groups as $group) {
            $groupVersions = [];
            foreach ($group['versions'] as $version) {
                $data = $versions[$version['url']];
                if ($data instanceof ExceptionInterface) {
                    $result->addError(\sprintf('Version %s: %s', $version['url'], $data->getMessage()));
                    continue 2;
                }
                $nameEn = PokeApiData::name($data, 'en') ?? $version['name'];
                $groupVersions[] = [
                    'slug' => $version['name'],
                    'nameFr' => PokeApiData::name($data, 'fr') ?? $nameEn,
                    'nameEn' => $nameEn,
                ];
            }

            $id = (int) $group['id'];
            $entity = $this->em->find(VersionGroup::class, $id);
            if (null === $entity) {
                $entity = new VersionGroup($id);
                $this->em->persist($entity);
                $result->recordCreated('version-group-'.$id);
            } else {
                $result->recordUpdated('version-group-'.$id);
            }
            $entity->update(
                $group['name'],
                PokeApiData::idFromUrl($group['generation']['url']),
                (int) $group['order'],
                $groupVersions,
            );
        }

        $this->em->flush();
        $this->em->clear();
    }

    /**
     * @param list<string> $urls
     */
    private function importMoves(array $urls, ImportResult $result): void
    {
        foreach ($this->api->fetchAll($urls) as $key => $move) {
            if ($move instanceof ExceptionInterface) {
                $result->addError(\sprintf('Move %s: %s', $urls[$key], $move->getMessage()));
                continue;
            }

            $id = (int) $move['id'];
            $entity = $this->em->find(Move::class, $id);
            if (null === $entity) {
                $entity = new Move($id);
                $this->em->persist($entity);
                $result->recordCreated('move-'.$id);
            } else {
                $result->recordUpdated('move-'.$id);
            }

            $nameEn = PokeApiData::name($move, 'en') ?? $move['name'];
            $entity->update(
                slug: $move['name'],
                nameFr: PokeApiData::name($move, 'fr') ?? $nameEn,
                nameEn: $nameEn,
                type: $move['type']['name'],
                damageClass: $move['damage_class']['name'] ?? null,
                power: $move['power'] ?? null,
                accuracy: $move['accuracy'] ?? null,
                pp: $move['pp'] ?? null,
                descriptionFr: self::latestText($move, 'fr'),
                descriptionEn: self::latestText($move, 'en'),
            );
        }

        $this->em->flush();
        $this->em->clear();
    }

    /**
     * PokeAPI lists the texts of a move from the oldest games to the latest ones.
     *
     * @param array<mixed> $move
     */
    private static function latestText(array $move, string $language): ?string
    {
        $text = null;
        foreach ($move['flavor_text_entries'] ?? [] as $entry) {
            if ($language === $entry['language']['name']) {
                $text = $entry['flavor_text'];
            }
        }

        return null === $text ? null : PokeApiData::cleanText($text);
    }
}
