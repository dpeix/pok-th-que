<?php

namespace App\Api;

use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Reads https://pokeapi.co/docs/v2.
 */
final class PokeApiClient
{
    public function __construct(
        #[Target('pokeapi.client')]
        private readonly HttpClientInterface $client,
    ) {
    }

    /**
     * @return list<string> URLs of the species, in Pokédex order
     *
     * @throws ExceptionInterface
     */
    public function listSpeciesUrls(int $limit, int $offset): array
    {
        $data = $this->client->request('GET', 'pokemon-species', [
            'query' => ['limit' => $limit, 'offset' => $offset],
        ])->toArray();

        return array_map(static fn (array $species): string => $species['url'], $data['results']);
    }

    /**
     * @template K of array-key
     *
     * @param array<K, string> $urls
     *
     * @return array<K, array<mixed>|ExceptionInterface>
     */
    public function fetchAll(array $urls): array
    {
        return JsonBatch::fetch($this->client, $urls);
    }
}
