<?php

namespace App\Tests\Import;

use App\Api\PokeApiClient;
use App\Command\ImportPokemonCommand;
use App\Entity\Pokemon;
use App\Import\PokemonImporter;
use App\Tests\Support\DatabaseTestCase;
use App\Tests\Support\ResetCounter;
use App\Tests\Support\RoutedMockClient;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class PokemonImporterTest extends DatabaseTestCase
{
    private RoutedMockClient $api;

    private ResetCounter $servicesResetter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->servicesResetter = new ResetCounter();

        $this->api = new RoutedMockClient('https://pokeapi.co/api/v2/');
        $this->api
            ->json('pokemon-species?limit=100000&offset=0', self::speciesList([1, 25]))
            ->json('pokemon-species/1/', self::species(1, 'bulbasaur', ['en' => 'Bulbasaur'], 1))
            ->json('pokemon/1/', self::pokemon(1, 'bulbasaur', ['grass', 'poison']))
            ->json('pokemon-species/25/', self::species(25, 'pikachu', ['fr' => 'Pikachu', 'en' => 'Pikachu', 'ja' => 'ピカチュウ'], 1))
            ->json('pokemon/25/', self::pokemon(25, 'pikachu', ['electric']));
    }

    public function testImportsPokemonWithFrenchAndEnglishData(): void
    {
        $tester = $this->runImport();

        $tester->assertCommandIsSuccessful();
        $pikachu = $this->em->find(Pokemon::class, 25);
        self::assertNotNull($pikachu);
        self::assertSame('pikachu', $pikachu->getSlug());
        self::assertSame('Pikachu', $pikachu->getNameFr());
        self::assertSame('Pikachu', $pikachu->getNameEn());
        self::assertSame(1, $pikachu->getGeneration());
        self::assertSame(4, $pikachu->getHeight());
        self::assertSame(60, $pikachu->getWeight());
        self::assertSame(['electric'], $pikachu->getTypes());
        self::assertSame(['hp' => 35, 'attack' => 55, 'speed' => 90], $pikachu->getStats());
        self::assertSame('https://sprites.test/25.png', $pikachu->getSpriteUrl());
        self::assertSame('https://sprites.test/artwork/25.png', $pikachu->getArtworkUrl());
        self::assertSame(2, $this->countPokemon());
    }

    public function testFallsBackToEnglishNameWhenFrenchNameIsMissing(): void
    {
        $this->runImport();

        self::assertSame('Bulbasaur', $this->em->find(Pokemon::class, 1)?->getNameFr());
    }

    public function testRunningTheImportTwiceUpdatesWithoutDuplicates(): void
    {
        $this->runImport();
        $this->api->json('pokemon-species/25/', self::species(25, 'pikachu', ['fr' => 'Pikachu (maj)', 'en' => 'Pikachu'], 1));

        $tester = $this->runImport();

        $tester->assertCommandIsSuccessful();
        self::assertSame(2, $this->countPokemon());
        $this->em->clear();
        self::assertSame('Pikachu (maj)', $this->em->find(Pokemon::class, 25)?->getNameFr());
    }

    public function testLimitAndOffsetAreSentToTheSpeciesList(): void
    {
        $this->api->json('pokemon-species?limit=1&offset=24', self::speciesList([25]));

        $tester = $this->runImport(['--limit' => '1', '--offset' => '24']);

        $tester->assertCommandIsSuccessful();
        self::assertSame(1, $this->countPokemon());
        self::assertNotNull($this->em->find(Pokemon::class, 25));
    }

    public function testFailedSpeciesIsReportedAndOthersAreImported(): void
    {
        $this->api->status('pokemon-species/1/', 500);

        $tester = $this->runImport();

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('1 error', $tester->getDisplay());
        self::assertSame(1, $this->countPokemon());
        self::assertNotNull($this->em->find(Pokemon::class, 25));
    }

    public function testResetsServicesAfterEachBatch(): void
    {
        $this->runImport();

        // 2 species fit in one batch
        self::assertSame(1, $this->servicesResetter->count);
    }

    public function testImportsGenusDescriptionsAndLearnset(): void
    {
        $this->api
            ->json('pokemon-species/25/', self::species(25, 'pikachu', ['fr' => 'Pikachu', 'en' => 'Pikachu'], 1, [
                'genera' => [
                    ['genus' => 'Pokémon Souris', 'language' => ['name' => 'fr', 'url' => '']],
                    ['genus' => 'Mouse Pokémon', 'language' => ['name' => 'en', 'url' => '']],
                ],
                'flavor_text_entries' => [
                    ['flavor_text' => "Texte\nde Rouge.", 'language' => ['name' => 'fr', 'url' => ''], 'version' => ['name' => 'red', 'url' => '']],
                    ['flavor_text' => "Red\ftext.", 'language' => ['name' => 'en', 'url' => ''], 'version' => ['name' => 'red', 'url' => '']],
                    ['flavor_text' => 'Texte de Bleu.', 'language' => ['name' => 'fr', 'url' => ''], 'version' => ['name' => 'blue', 'url' => '']],
                    ['flavor_text' => 'ピカチュウ', 'language' => ['name' => 'ja', 'url' => ''], 'version' => ['name' => 'red', 'url' => '']],
                ],
            ]))
            ->json('pokemon/25/', self::pokemon(25, 'pikachu', ['electric'], [
                'moves' => [
                    ['move' => ['name' => 'thunder-shock', 'url' => 'https://pokeapi.co/api/v2/move/84/'], 'version_group_details' => [
                        self::learn('red-blue', 'level-up', 1),
                    ]],
                    ['move' => ['name' => 'thunderbolt', 'url' => 'https://pokeapi.co/api/v2/move/85/'], 'version_group_details' => [
                        self::learn('red-blue', 'machine', 0),
                        self::learn('scarlet-violet', 'level-up', 26),
                    ]],
                ],
            ]));

        $tester = $this->runImport();

        $tester->assertCommandIsSuccessful();
        $pikachu = $this->em->find(Pokemon::class, 25);
        self::assertSame('Pokémon Souris', $pikachu?->getGenusFr());
        self::assertSame('Mouse Pokémon', $pikachu->getGenusEn());
        self::assertSame([
            'red' => ['fr' => 'Texte de Rouge.', 'en' => 'Red text.'],
            'blue' => ['fr' => 'Texte de Bleu.', 'en' => null],
        ], $pikachu->getDescriptions());
        self::assertSame([
            'red-blue' => [[84, 'level-up', 1], [85, 'machine', 0]],
            'scarlet-violet' => [[85, 'level-up', 26]],
        ], $pikachu->getLearnset());
    }

    public function testImportsEvolutionsFromTheEvolutionChain(): void
    {
        $chain = ['evolution_chain' => ['url' => 'https://pokeapi.co/api/v2/evolution-chain/10/']];
        $this->api
            ->json('pokemon-species?limit=100000&offset=0', self::speciesList([25, 26, 172]))
            ->json('pokemon-species/172/', self::species(172, 'pichu', ['fr' => 'Pichu', 'en' => 'Pichu'], 2, $chain))
            ->json('pokemon/172/', self::pokemon(172, 'pichu', ['electric']))
            ->json('pokemon-species/25/', self::species(25, 'pikachu', ['fr' => 'Pikachu', 'en' => 'Pikachu'], 1, $chain + [
                'evolves_from_species' => ['name' => 'pichu', 'url' => 'https://pokeapi.co/api/v2/pokemon-species/172/'],
            ]))
            ->json('pokemon-species/26/', self::species(26, 'raichu', ['fr' => 'Raichu', 'en' => 'Raichu'], 1, $chain + [
                'evolves_from_species' => ['name' => 'pikachu', 'url' => 'https://pokeapi.co/api/v2/pokemon-species/25/'],
            ]))
            ->json('pokemon/26/', self::pokemon(26, 'raichu', ['electric']))
            ->json('evolution-chain/10/', ['id' => 10, 'chain' => [
                'species' => ['name' => 'pichu', 'url' => 'https://pokeapi.co/api/v2/pokemon-species/172/'],
                'evolution_details' => [],
                'evolves_to' => [[
                    'species' => ['name' => 'pikachu', 'url' => 'https://pokeapi.co/api/v2/pokemon-species/25/'],
                    'evolution_details' => [[
                        'trigger' => ['name' => 'level-up', 'url' => ''],
                        'min_happiness' => 220,
                        'min_level' => null,
                        'item' => null,
                        'needs_overworld_rain' => false,
                        'time_of_day' => '',
                    ]],
                    'evolves_to' => [[
                        'species' => ['name' => 'raichu', 'url' => 'https://pokeapi.co/api/v2/pokemon-species/26/'],
                        'evolution_details' => [
                            ['trigger' => ['name' => 'level-up', 'url' => ''], 'location' => ['name' => 'old-place', 'url' => '']],
                            ['trigger' => ['name' => 'use-item', 'url' => ''], 'item' => ['name' => 'thunder-stone', 'url' => 'https://pokeapi.co/api/v2/item/83/'], 'is_default' => true],
                        ],
                        'evolves_to' => [],
                    ]],
                ]],
            ]])
            ->json('item/83/', ['id' => 83, 'name' => 'thunder-stone', 'names' => [
                ['name' => 'Pierre Foudre', 'language' => ['name' => 'fr', 'url' => '']],
                ['name' => 'Thunder Stone', 'language' => ['name' => 'en', 'url' => '']],
            ]]);

        $tester = $this->runImport();

        $tester->assertCommandIsSuccessful();
        $pichu = $this->em->find(Pokemon::class, 172);
        self::assertSame(10, $pichu?->getEvolutionChainId());
        self::assertNull($pichu->getEvolvesFromId());
        self::assertNull($pichu->getEvolutionCondition());

        $pikachu = $this->em->find(Pokemon::class, 25);
        self::assertSame(10, $pikachu?->getEvolutionChainId());
        self::assertSame(172, $pikachu->getEvolvesFromId());
        self::assertSame(['trigger' => 'level-up', 'min_happiness' => 220], $pikachu->getEvolutionCondition());

        // The default detail wins over the others
        $raichu = $this->em->find(Pokemon::class, 26);
        self::assertSame(25, $raichu?->getEvolvesFromId());
        self::assertSame([
            'trigger' => 'use-item',
            'item' => 'thunder-stone',
            'is_default' => true,
            'item_name' => ['fr' => 'Pierre Foudre', 'en' => 'Thunder Stone'],
        ], $raichu->getEvolutionCondition());

        self::assertSame(1, \count(array_keys($this->api->requestedPaths, 'evolution-chain/10/', true)));
    }

    public function testFailedEvolutionChainIsReportedAndThePokemonIsImported(): void
    {
        $this->api->json('pokemon-species/25/', self::species(25, 'pikachu', ['fr' => 'Pikachu', 'en' => 'Pikachu'], 1, [
            'evolution_chain' => ['url' => 'https://pokeapi.co/api/v2/evolution-chain/10/'],
        ]));
        $this->api->status('evolution-chain/10/', 500);

        $tester = $this->runImport();

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('1 error', $tester->getDisplay());
        self::assertNull($this->em->find(Pokemon::class, 25)?->getEvolutionChainId());
    }

    /**
     * @param array<string, string> $options
     */
    private function runImport(array $options = []): CommandTester
    {
        $importer = new PokemonImporter(new PokeApiClient($this->api->client()), $this->em);
        $tester = new CommandTester(new ImportPokemonCommand($importer, $this->servicesResetter));
        $tester->execute($options);

        return $tester;
    }

    /**
     * @return array<string, mixed>
     */
    private static function learn(string $versionGroup, string $method, int $level): array
    {
        return [
            'level_learned_at' => $level,
            'move_learn_method' => ['name' => $method, 'url' => ''],
            'version_group' => ['name' => $versionGroup, 'url' => ''],
            'order' => null,
        ];
    }

    private function countPokemon(): int
    {
        return $this->em->getRepository(Pokemon::class)->count([]);
    }

    /**
     * @param list<int> $ids
     *
     * @return array<string, mixed>
     */
    private static function speciesList(array $ids): array
    {
        return [
            'count' => \count($ids),
            'results' => array_map(
                static fn (int $id): array => ['name' => 'species-'.$id, 'url' => "https://pokeapi.co/api/v2/pokemon-species/$id/"],
                $ids,
            ),
        ];
    }

    /**
     * @param array<string, string> $names name by language code
     * @param array<string, mixed>  $extra other fields of the species
     *
     * @return array<string, mixed>
     */
    private static function species(int $id, string $slug, array $names, int $generation, array $extra = []): array
    {
        $languageNames = [];
        foreach ($names as $language => $name) {
            $languageNames[] = ['name' => $name, 'language' => ['name' => $language, 'url' => 'https://pokeapi.co/api/v2/language/0/']];
        }

        return $extra + [
            'id' => $id,
            'name' => $slug,
            'names' => $languageNames,
            'generation' => ['name' => 'generation-i', 'url' => "https://pokeapi.co/api/v2/generation/$generation/"],
            'varieties' => [
                ['is_default' => false, 'pokemon' => ['name' => $slug.'-alt', 'url' => 'https://pokeapi.co/api/v2/pokemon/10080/']],
                ['is_default' => true, 'pokemon' => ['name' => $slug, 'url' => "https://pokeapi.co/api/v2/pokemon/$id/"]],
            ],
        ];
    }

    /**
     * @param list<string>         $types
     * @param array<string, mixed> $extra other fields of the Pokémon
     *
     * @return array<string, mixed>
     */
    private static function pokemon(int $id, string $slug, array $types, array $extra = []): array
    {
        return $extra + [
            'id' => $id,
            'name' => $slug,
            'height' => 4,
            'weight' => 60,
            'types' => array_map(
                static fn (string $type, int $i): array => ['slot' => $i + 1, 'type' => ['name' => $type, 'url' => 'https://pokeapi.co/api/v2/type/0/']],
                $types,
                array_keys($types),
            ),
            'stats' => [
                ['base_stat' => 35, 'effort' => 0, 'stat' => ['name' => 'hp', 'url' => 'https://pokeapi.co/api/v2/stat/1/']],
                ['base_stat' => 55, 'effort' => 0, 'stat' => ['name' => 'attack', 'url' => 'https://pokeapi.co/api/v2/stat/2/']],
                ['base_stat' => 90, 'effort' => 2, 'stat' => ['name' => 'speed', 'url' => 'https://pokeapi.co/api/v2/stat/6/']],
            ],
            'sprites' => [
                'front_default' => "https://sprites.test/$id.png",
                'other' => ['official-artwork' => ['front_default' => "https://sprites.test/artwork/$id.png"]],
            ],
        ];
    }
}
