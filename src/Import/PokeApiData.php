<?php

namespace App\Import;

/**
 * Reads the fields that PokeAPI resources share.
 */
final class PokeApiData
{
    /**
     * @param array<mixed> $resource a resource with a "names" list
     */
    public static function name(array $resource, string $language): ?string
    {
        return self::localized($resource['names'] ?? [], $language, 'name');
    }

    /**
     * @param list<array<mixed>> $entries entries with a "language" field
     */
    public static function localized(array $entries, string $language, string $field): ?string
    {
        foreach ($entries as $entry) {
            if ($language === $entry['language']['name']) {
                return $entry[$field];
            }
        }

        return null;
    }

    /**
     * The texts of the games keep their line breaks, form feeds and soft hyphens: turn them into spaces.
     */
    public static function cleanText(string $text): string
    {
        return trim(preg_replace('/[\s\x{00AD}]+/u', ' ', $text) ?? $text);
    }

    /** PokeAPI resource URLs end with the id: ".../generation/1/". */
    public static function idFromUrl(string $url): int
    {
        return (int) basename(rtrim($url, '/'));
    }
}
