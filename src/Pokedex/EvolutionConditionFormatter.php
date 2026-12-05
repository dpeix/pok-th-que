<?php

namespace App\Pokedex;

use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Describes in French how a Pokémon evolves, from the evolution condition stored by the import.
 * Rare fields (steps, damage taken, region...) are not described: the trigger name covers them.
 */
final class EvolutionConditionFormatter
{
    private const array TIMES_OF_DAY = ['day' => 'Le jour', 'night' => 'La nuit', 'dusk' => 'Au crépuscule'];

    private const array GENDERS = [1 => 'Femelle', 2 => 'Mâle'];

    private const array PHYSICAL_STATS = [1 => 'Attaque > Défense', 0 => 'Attaque = Défense', -1 => 'Attaque < Défense'];

    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    /**
     * @param array<string, mixed>  $condition
     * @param array<string, string> $moveNames    French move names by slug
     * @param array<string, string> $pokemonNames French Pokémon names by slug
     */
    public function format(array $condition, array $moveNames = [], array $pokemonNames = []): string
    {
        $trigger = $condition['trigger'] ?? 'unclassified';
        $parts = [match ($trigger) {
            'level-up' => isset($condition['min_level'])
                ? 'Niveau '.$condition['min_level']
                : $this->translator->trans('evolution_trigger.level-up'),
            'use-item' => $condition['item_name']['fr'] ?? $condition['item'] ?? $this->translator->trans('evolution_trigger.use-item'),
            default => $this->translator->trans('evolution_trigger.'.$trigger),
        }];

        if ('level-up' !== $trigger && isset($condition['min_level'])) {
            $parts[] = 'Niveau '.$condition['min_level'];
        }
        if ('use-item' !== $trigger && isset($condition['item'])) {
            $parts[] = $condition['item_name']['fr'] ?? $condition['item'];
        }
        if (isset($condition['held_item'])) {
            $parts[] = 'En tenant '.($condition['held_item_name']['fr'] ?? $condition['held_item']);
        }
        if (isset($condition['min_happiness'])) {
            $parts[] = 'Bonheur ≥ '.$condition['min_happiness'];
        }
        if (isset($condition['min_affection'])) {
            $parts[] = 'Affection ≥ '.$condition['min_affection'];
        }
        if (isset($condition['min_beauty'])) {
            $parts[] = 'Beauté ≥ '.$condition['min_beauty'];
        }
        if (isset($condition['time_of_day'])) {
            $parts[] = self::TIMES_OF_DAY[$condition['time_of_day']] ?? $condition['time_of_day'];
        }
        if (isset($condition['known_move'])) {
            $parts[] = 'En connaissant '.($moveNames[$condition['known_move']] ?? $condition['known_move']);
        }
        if (isset($condition['known_move_type'])) {
            $parts[] = 'En connaissant une capacité de type '.$this->translator->trans('type.'.$condition['known_move_type']);
        }
        if (isset($condition['location'])) {
            $parts[] = 'À un endroit précis';
        }
        if (isset($condition['needs_overworld_rain'])) {
            $parts[] = 'Sous la pluie';
        }
        if (isset($condition['turn_upside_down'])) {
            $parts[] = 'Console à l’envers';
        }
        if (isset($condition['gender'])) {
            $parts[] = self::GENDERS[$condition['gender']] ?? 'Genre '.$condition['gender'];
        }
        if (isset($condition['relative_physical_stats'])) {
            $parts[] = self::PHYSICAL_STATS[$condition['relative_physical_stats']] ?? '';
        }
        if (isset($condition['party_species'])) {
            $parts[] = 'Avec '.($pokemonNames[$condition['party_species']] ?? $condition['party_species']).' dans l’équipe';
        }
        if (isset($condition['party_type'])) {
            $parts[] = 'Avec un Pokémon de type '.$this->translator->trans('type.'.$condition['party_type']).' dans l’équipe';
        }
        if (isset($condition['trade_species'])) {
            $parts[] = 'Contre '.($pokemonNames[$condition['trade_species']] ?? $condition['trade_species']);
        }

        return implode(' · ', array_filter($parts));
    }
}
