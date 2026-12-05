<?php

namespace App\Pokedex;

use App\Entity\Move;

/**
 * Groups the moves a Pokémon learns in one version group by learn method.
 */
final class Learnset
{
    /** The usual methods first, in this order; the others follow in the order of the data. */
    private const array METHOD_ORDER = ['level-up', 'machine', 'egg', 'tutor'];

    /**
     * @param list<array{0: int, 1: string, 2: int}> $entries [move id, learn method, level] lists
     * @param array<int, Move>                       $moves   moves by id
     *
     * @return list<array{method: string, rows: list<array{moveId: int, move: ?Move, name: string, level: int}>}>
     */
    public static function sections(array $entries, array $moves): array
    {
        $rowsByMethod = [];
        foreach ($entries as [$moveId, $method, $level]) {
            $move = $moves[$moveId] ?? null;
            $row = ['moveId' => $moveId, 'move' => $move, 'name' => $move?->getNameFr() ?? 'Attaque n° '.$moveId, 'level' => $level];
            // A move is listed once per method, except for level-up where each level counts
            $key = 'level-up' === $method ? $moveId.'-'.$level : (string) $moveId;
            $rowsByMethod[$method][$key] = $row;
        }

        $collator = new \Collator('fr_FR');
        $sections = [];
        foreach ($rowsByMethod as $method => $rows) {
            $rows = array_values($rows);
            usort($rows, static function (array $a, array $b) use ($method, $collator): int {
                if ('level-up' === $method && $a['level'] !== $b['level']) {
                    return $a['level'] <=> $b['level'];
                }

                return (int) $collator->compare($a['name'], $b['name']);
            });
            $sections[$method] = ['method' => $method, 'rows' => $rows];
        }

        $rank = static function (string $method): int {
            $index = array_search($method, self::METHOD_ORDER, true);

            return false === $index ? \count(self::METHOD_ORDER) : $index;
        };
        // The sort is stable: the other methods keep the order of the data
        uksort($sections, static fn (string $a, string $b): int => $rank($a) <=> $rank($b));

        return array_values($sections);
    }
}
