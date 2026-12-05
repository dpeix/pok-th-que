<?php

namespace App\Pokedex;

use function Symfony\Component\String\u;

/**
 * Filters the Pokédex list. The name search ignores case and accents, and looks at the French and English names.
 */
final class PokedexFilter
{
    /**
     * @param list<PokedexEntry> $entries
     *
     * @return list<PokedexEntry>
     */
    public static function apply(array $entries, string $query, ?int $generation, string $type): array
    {
        $query = self::normalize($query);

        return array_values(array_filter($entries, static fn (PokedexEntry $entry): bool => (
            '' === $query
                || str_contains(self::normalize($entry->nameFr), $query)
                || str_contains(self::normalize($entry->nameEn), $query)
        )
            && (null === $generation || $generation === $entry->generation)
            && ('' === $type || \in_array($type, $entry->types, true))));
    }

    private static function normalize(string $text): string
    {
        return u($text)->ascii()->lower()->trim()->toString();
    }
}
