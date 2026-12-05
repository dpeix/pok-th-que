<?php

namespace App\Api;

use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Reads https://tcgdex.dev (REST API v2).
 */
final class TcgdexClient
{
    public function __construct(
        #[Target('tcgdex.client')]
        private readonly HttpClientInterface $client,
    ) {
    }

    /**
     * @return list<string>
     *
     * @throws ExceptionInterface
     */
    public function listSetIds(string $language): array
    {
        $sets = $this->client->request('GET', $language.'/sets')->toArray();

        return array_map(static fn (array $set): string => $set['id'], $sets);
    }

    /**
     * @return array<mixed>
     *
     * @throws ExceptionInterface
     */
    public function getSet(string $language, string $setId): array
    {
        return $this->client->request('GET', $language.'/sets/'.rawurlencode($setId))->toArray();
    }

    /**
     * @param list<string> $cardIds
     *
     * @return array<string, array<mixed>|ExceptionInterface> card data, or the error, by card id
     */
    public function getCards(string $language, array $cardIds): array
    {
        $urls = [];
        foreach ($cardIds as $cardId) {
            $urls[$cardId] = $language.'/cards/'.rawurlencode($cardId);
        }

        return JsonBatch::fetch($this->client, $urls);
    }
}
