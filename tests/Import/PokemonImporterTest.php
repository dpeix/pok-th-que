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
     *
     * @return array<string, mixed>
     */
    private static function species(int $id, string $slug, array $names, int $generation): array
    {
        $languageNames = [];
        foreach ($names as $language => $name) {
            $languageNames[] = ['name' => $name, 'language' => ['name' => $language, 'url' => 'https://pokeapi.co/api/v2/language/0/']];
        }

        return [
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
     * @param list<string> $types
     *
     * @return array<string, mixed>
     */
    private static function pokemon(int $id, string $slug, array $types): array
    {
        return [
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
