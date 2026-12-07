<?php

namespace App\Controller;

use App\Entity\VersionGroup;
use App\Pokedex\Descriptions;
use App\Pokedex\EvolutionTreeBuilder;
use App\Pokedex\Learnset;
use App\Pokedex\PokedexEntry;
use App\Pokedex\PokedexFilter;
use App\Pokedex\TypeChart;
use App\Repository\CardRepository;
use App\Repository\MoveRepository;
use App\Repository\PokemonRepository;
use App\Repository\VersionGroupRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

final class PokedexController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function home(): RedirectResponse
    {
        return $this->redirectToRoute('app_pokedex');
    }

    #[Route('/pokedex', name: 'app_pokedex', methods: ['GET'])]
    public function index(
        PokemonRepository $pokemonRepository,
        TranslatorInterface $translator,
        #[MapQueryParameter] string $q = '',
        // A string, not an int: the "all generations" choice sends an empty value
        #[MapQueryParameter] string $generation = '',
        #[MapQueryParameter] string $type = '',
    ): Response {
        $entries = $pokemonRepository->findPokedexEntries();
        $selectedGeneration = ctype_digit($generation) ? (int) $generation : null;

        $generations = array_values(array_unique(array_filter(array_map(static fn (PokedexEntry $entry): ?int => $entry->generation, $entries))));
        sort($generations);

        $types = [];
        foreach ($entries as $entry) {
            foreach ($entry->types as $slug) {
                $types[$slug] = $translator->trans('type.'.$slug);
            }
        }
        asort($types, \SORT_LOCALE_STRING);

        return $this->render('pokedex/index.html.twig', [
            'entries' => PokedexFilter::apply($entries, $q, $selectedGeneration, $type),
            'query' => $q,
            'generation' => $selectedGeneration,
            'type' => $type,
            'generations' => $generations,
            'types' => $types,
        ]);
    }

    #[Route('/pokedex/{id}', name: 'app_pokemon_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(
        int $id,
        PokemonRepository $pokemonRepository,
        VersionGroupRepository $versionGroupRepository,
        MoveRepository $moveRepository,
        CardRepository $cardRepository,
        EvolutionTreeBuilder $evolutionTreeBuilder,
        #[MapQueryParameter] string $jeu = '',
    ): Response {
        $pokemon = $pokemonRepository->find($id) ?? throw $this->createNotFoundException(\sprintf('No Pokémon %d.', $id));

        $versionGroups = $versionGroupRepository->findAllBySlug();
        $versionNames = [];
        foreach ($versionGroups as $group) {
            foreach ($group->getVersions() as $version) {
                $versionNames[$version['slug']] = $version['nameFr'];
            }
        }

        // The games of the learnset, from the latest to the oldest, grouped by generation
        $learnset = $pokemon->getLearnset();
        $games = array_values(array_filter(
            array_reverse($versionGroups),
            static fn (VersionGroup $group): bool => isset($learnset[$group->getSlug()]),
        ));
        $selectedGame = isset($learnset[$jeu]) ? $jeu : self::defaultGame($games, $learnset);
        $gamesByGeneration = [];
        foreach (array_reverse($games) as $group) {
            $gamesByGeneration[$group->getGeneration()][] = $group;
        }

        $entries = null === $selectedGame ? [] : $learnset[$selectedGame];

        return $this->render('pokedex/show.html.twig', [
            'pokemon' => $pokemon,
            'previous' => $pokemonRepository->findPrevious($id),
            'next' => $pokemonRepository->findNext($id),
            'descriptions' => Descriptions::group($pokemon->getDescriptions(), $versionNames),
            'evolutions' => $evolutionTreeBuilder->build($pokemon),
            'typeDefenses' => TypeChart::defensive($pokemon->getTypes()),
            'gamesByGeneration' => $gamesByGeneration,
            'selectedGame' => $selectedGame,
            'moveSections' => Learnset::sections($entries, $moveRepository->findByIds(array_column($entries, 0))),
            'cards' => $cardRepository->findByPokemon($id),
        ]);
    }

    /**
     * The latest game where the Pokémon learns moves by levelling up: some recent games (Pokémon Champions) only
     * list other learn methods.
     *
     * @param list<VersionGroup>                                    $games from the latest to the oldest
     * @param array<string, list<array{0: int, 1: string, 2: int}>> $learnset
     */
    private static function defaultGame(array $games, array $learnset): ?string
    {
        foreach ($games as $game) {
            if (\in_array('level-up', array_column($learnset[$game->getSlug()], 1), true)) {
                return $game->getSlug();
            }
        }

        return ($games[0] ?? null)?->getSlug();
    }
}
