<?php

namespace App\Pokedex;

/**
 * Groups the Pokédex texts of the games that share the same text.
 */
final class Descriptions
{
    /**
     * @param array<string, array{fr: ?string, en: ?string}> $descriptions texts by version slug
     * @param array<string, string>                           $versionNames French version names by slug
     *
     * @return list<array{versions: list<string>, text: string, language: string}> the French text, or else the English one
     */
    public static function group(array $descriptions, array $versionNames): array
    {
        $groups = [];
        foreach ($descriptions as $version => $texts) {
            $language = null !== $texts['fr'] ? 'fr' : 'en';
            $text = $texts[$language];
            if (null === $text) {
                continue;
            }
            $groups[$language.$text] ??= ['versions' => [], 'text' => $text, 'language' => $language];
            $groups[$language.$text]['versions'][] = $versionNames[$version] ?? $version;
        }

        return array_values($groups);
    }
}
