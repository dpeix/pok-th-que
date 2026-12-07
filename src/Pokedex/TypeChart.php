<?php

namespace App\Pokedex;

/**
 * The damage multipliers between types, from generation 6 (the one that added the fairy type) onwards.
 */
final class TypeChart
{
    /**
     * Attacking type => defending type => multiplier, when the multiplier is not 1. The types follow the PokeAPI order.
     */
    private const array CHART = [
        'normal' => ['rock' => 0.5, 'ghost' => 0, 'steel' => 0.5],
        'fighting' => ['normal' => 2, 'flying' => 0.5, 'poison' => 0.5, 'rock' => 2, 'bug' => 0.5, 'ghost' => 0, 'steel' => 2, 'psychic' => 0.5, 'ice' => 2, 'dark' => 2, 'fairy' => 0.5],
        'flying' => ['fighting' => 2, 'rock' => 0.5, 'bug' => 2, 'steel' => 0.5, 'grass' => 2, 'electric' => 0.5],
        'poison' => ['poison' => 0.5, 'ground' => 0.5, 'rock' => 0.5, 'ghost' => 0.5, 'steel' => 0, 'grass' => 2, 'fairy' => 2],
        'ground' => ['flying' => 0, 'poison' => 2, 'rock' => 2, 'bug' => 0.5, 'steel' => 2, 'fire' => 2, 'grass' => 0.5, 'electric' => 2],
        'rock' => ['fighting' => 0.5, 'flying' => 2, 'ground' => 0.5, 'bug' => 2, 'steel' => 0.5, 'fire' => 2, 'ice' => 2],
        'bug' => ['fighting' => 0.5, 'flying' => 0.5, 'poison' => 0.5, 'ghost' => 0.5, 'steel' => 0.5, 'fire' => 0.5, 'grass' => 2, 'psychic' => 2, 'dark' => 2, 'fairy' => 0.5],
        'ghost' => ['normal' => 0, 'ghost' => 2, 'psychic' => 2, 'dark' => 0.5],
        'steel' => ['rock' => 2, 'steel' => 0.5, 'fire' => 0.5, 'water' => 0.5, 'electric' => 0.5, 'ice' => 2, 'fairy' => 2],
        'fire' => ['rock' => 0.5, 'bug' => 2, 'steel' => 2, 'fire' => 0.5, 'water' => 0.5, 'grass' => 2, 'ice' => 2, 'dragon' => 0.5],
        'water' => ['ground' => 2, 'rock' => 2, 'fire' => 2, 'water' => 0.5, 'grass' => 0.5, 'dragon' => 0.5],
        'grass' => ['flying' => 0.5, 'poison' => 0.5, 'ground' => 2, 'rock' => 2, 'bug' => 0.5, 'steel' => 0.5, 'fire' => 0.5, 'water' => 2, 'grass' => 0.5, 'dragon' => 0.5],
        'electric' => ['flying' => 2, 'ground' => 0, 'water' => 2, 'grass' => 0.5, 'electric' => 0.5, 'dragon' => 0.5],
        'psychic' => ['fighting' => 2, 'poison' => 2, 'steel' => 0.5, 'psychic' => 0.5, 'dark' => 0],
        'ice' => ['flying' => 2, 'ground' => 2, 'steel' => 0.5, 'fire' => 0.5, 'water' => 0.5, 'grass' => 2, 'ice' => 0.5, 'dragon' => 2],
        'dragon' => ['steel' => 0.5, 'dragon' => 2, 'fairy' => 0],
        'dark' => ['fighting' => 0.5, 'ghost' => 2, 'psychic' => 2, 'dark' => 0.5, 'fairy' => 0.5],
        'fairy' => ['fighting' => 2, 'poison' => 0.5, 'steel' => 0.5, 'fire' => 0.5, 'dragon' => 2, 'dark' => 2],
    ];

    /**
     * The attacking types that do not deal normal damage to a Pokémon of these types. A type missing from the
     * chart (such as "unknown") changes nothing.
     *
     * @param list<string> $types the types of the defending Pokémon
     *
     * @return array<'4'|'2'|'0.5'|'0.25'|'0', list<string>> attacking types by multiplier, in the order of the chart
     */
    public static function defensive(array $types): array
    {
        $groups = ['4' => [], '2' => [], '0.5' => [], '0.25' => [], '0' => []];
        foreach (self::CHART as $attacking => $multipliers) {
            $multiplier = 1;
            foreach ($types as $type) {
                $multiplier *= $multipliers[$type] ?? 1;
            }
            $key = (string) $multiplier;
            if (isset($groups[$key])) {
                $groups[$key][] = $attacking;
            }
        }

        return $groups;
    }
}
