<?php

namespace App\Api;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Sends GET requests concurrently and decodes their JSON bodies.
 */
final class JsonBatch
{
    /**
     * @template K of array-key
     *
     * @param array<K, string> $urls URLs, absolute or relative to the base URI of the client
     *
     * @return array<K, array<mixed>|ExceptionInterface> the decoded body, or the error, for each key
     */
    public static function fetch(HttpClientInterface $client, array $urls): array
    {
        // The requests start when they are created: create them all before reading any of them.
        $responses = array_map(static fn (string $url) => $client->request('GET', $url), $urls);

        $results = [];
        foreach ($responses as $key => $response) {
            try {
                $results[$key] = $response->toArray();
            } catch (ExceptionInterface $e) {
                $results[$key] = $e;
            }
        }

        return $results;
    }
}
