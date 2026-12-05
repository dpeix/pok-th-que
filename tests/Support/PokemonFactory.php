<?php

namespace App\Tests\Support;

use App\Entity\Pokemon;

/**
 * Builds Pokémon for the page tests.
 */
final class PokemonFactory
{
    /**
     * @param list<string>       $types
     * @param array<string, int> $stats
     */
    public static function create(
        int $id,
        string $slug,
        string $nameFr,
        string $nameEn,
        array $types,
        int $generation = 1,
        array $stats = ['hp' => 35, 'attack' => 55, 'defense' => 40, 'special-attack' => 50, 'special-defense' => 50, 'speed' => 90],
    ): Pokemon {
        $pokemon = new Pokemon($id, $slug);
        $pokemon->update(
            slug: $slug,
            nameFr: $nameFr,
            nameEn: $nameEn,
            generation: $generation,
            height: 4,
            weight: 60,
            types: $types,
            stats: $stats,
            spriteUrl: "https://sprites.test/$id.png",
            artworkUrl: "https://sprites.test/artwork/$id.png",
        );

        return $pokemon;
    }
}
