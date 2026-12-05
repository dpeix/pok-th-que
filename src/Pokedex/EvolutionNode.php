<?php

namespace App\Pokedex;

use App\Entity\Pokemon;

final readonly class EvolutionNode
{
    /**
     * @param string|null         $condition how the previous stage evolves into this one, null for the first stage
     * @param list<EvolutionNode> $children
     */
    public function __construct(
        public Pokemon $pokemon,
        public ?string $condition,
        public array $children,
    ) {
    }
}
