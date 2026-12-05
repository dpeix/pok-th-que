<?php

namespace App\Pokedex;

/**
 * The fields of a Pokémon that the Pokédex list shows: loading the entities would also read their moves.
 */
final readonly class PokedexEntry
{
    /**
     * @param list<string> $types
     */
    public function __construct(
        public int $id,
        public string $nameFr,
        public string $nameEn,
        public ?int $generation,
        public array $types,
        public ?string $spriteUrl,
    ) {
    }
}
