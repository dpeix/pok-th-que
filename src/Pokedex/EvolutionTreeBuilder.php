<?php

namespace App\Pokedex;

use App\Entity\Pokemon;
use App\Repository\MoveRepository;
use App\Repository\PokemonRepository;

/**
 * Builds the evolution family of a Pokémon as a tree: a stage can evolve into several Pokémon (Évoli).
 */
final class EvolutionTreeBuilder
{
    public function __construct(
        private readonly PokemonRepository $pokemonRepository,
        private readonly MoveRepository $moveRepository,
        private readonly EvolutionConditionFormatter $formatter,
    ) {
    }

    /**
     * @return list<EvolutionNode> the first stages; empty when the Pokémon does not evolve
     */
    public function build(Pokemon $pokemon): array
    {
        $chainId = $pokemon->getEvolutionChainId();
        $family = null === $chainId ? [] : $this->pokemonRepository->findFamily($chainId);
        if (\count($family) < 2) {
            return [];
        }

        $moveSlugs = [];
        $pokemonSlugs = [];
        foreach ($family as $member) {
            $condition = $member->getEvolutionCondition() ?? [];
            if (isset($condition['known_move'])) {
                $moveSlugs[] = $condition['known_move'];
            }
            foreach (['party_species', 'trade_species'] as $field) {
                if (isset($condition[$field])) {
                    $pokemonSlugs[] = $condition[$field];
                }
            }
        }
        $moveNames = array_map(static fn ($move): string => $move->getNameFr(), $this->moveRepository->findBySlugs($moveSlugs));
        $pokemonNames = array_map(static fn (Pokemon $p): string => $p->getNameFr(), $this->pokemonRepository->findBySlugs($pokemonSlugs));

        $ids = array_map(static fn (Pokemon $member): int => $member->getId(), $family);
        $childrenOf = [];
        $roots = [];
        foreach ($family as $member) {
            $parentId = $member->getEvolvesFromId();
            if (null !== $parentId && \in_array($parentId, $ids, true)) {
                $childrenOf[$parentId][] = $member;
            } else {
                $roots[] = $member;
            }
        }

        $buildNode = function (Pokemon $member, bool $isRoot) use (&$buildNode, $childrenOf, $moveNames, $pokemonNames): EvolutionNode {
            $condition = $member->getEvolutionCondition();

            return new EvolutionNode(
                $member,
                $isRoot || null === $condition ? null : $this->formatter->format($condition, $moveNames, $pokemonNames),
                array_map(static fn (Pokemon $child): EvolutionNode => $buildNode($child, false), $childrenOf[$member->getId()] ?? []),
            );
        };

        return array_map(static fn (Pokemon $root): EvolutionNode => $buildNode($root, true), $roots);
    }
}
