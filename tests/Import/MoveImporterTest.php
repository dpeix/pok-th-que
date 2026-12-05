<?php

namespace App\Tests\Import;

use App\Api\PokeApiClient;
use App\Command\ImportMovesCommand;
use App\Entity\Move;
use App\Entity\VersionGroup;
use App\Import\MoveImporter;
use App\Tests\Support\DatabaseTestCase;
use App\Tests\Support\ResetCounter;
use App\Tests\Support\RoutedMockClient;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class MoveImporterTest extends DatabaseTestCase
{
    private const string API = 'https://pokeapi.co/api/v2/';

    private RoutedMockClient $api;

    private ResetCounter $servicesResetter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->servicesResetter = new ResetCounter();
        $this->api = new RoutedMockClient(self::API);
        $this->api
            ->json('version-group?limit=1000', ['results' => [['name' => 'red-blue', 'url' => self::API.'version-group/1/']]])
            ->json('version-group/1/', [
                'id' => 1,
                'name' => 'red-blue',
                'order' => 1,
                'generation' => ['name' => 'generation-i', 'url' => self::API.'generation/1/'],
                'versions' => [
                    ['name' => 'red', 'url' => self::API.'version/1/'],
                    ['name' => 'blue', 'url' => self::API.'version/2/'],
                ],
            ])
            ->json('version/1/', ['id' => 1, 'name' => 'red', 'names' => self::names(['fr' => 'Rouge', 'en' => 'Red'])])
            ->json('version/2/', ['id' => 2, 'name' => 'blue', 'names' => self::names(['fr' => 'Bleu', 'en' => 'Blue'])])
            ->json('move?limit=10000', ['results' => [
                ['name' => 'growl', 'url' => self::API.'move/45/'],
                ['name' => 'thunderbolt', 'url' => self::API.'move/85/'],
            ]])
            ->json('move/45/', self::move(45, 'growl', ['fr' => 'Rugissement', 'en' => 'Growl'], 'normal', 'status', null, 100, 40))
            ->json('move/85/', self::move(85, 'thunderbolt', ['fr' => 'Tonnerre', 'en' => 'Thunderbolt'], 'electric', 'special', 90, 100, 15));
    }

    public function testImportsVersionGroupsWithTheirVersionNames(): void
    {
        $tester = $this->runImport();

        $tester->assertCommandIsSuccessful();
        $group = $this->em->find(VersionGroup::class, 1);
        self::assertNotNull($group);
        self::assertSame('red-blue', $group->getSlug());
        self::assertSame(1, $group->getGeneration());
        self::assertSame(1, $group->getSortOrder());
        self::assertSame('Rouge / Bleu', $group->getNameFr());
        self::assertSame('Red / Blue', $group->getNameEn());
        self::assertSame([
            ['slug' => 'red', 'nameFr' => 'Rouge', 'nameEn' => 'Red'],
            ['slug' => 'blue', 'nameFr' => 'Bleu', 'nameEn' => 'Blue'],
        ], $group->getVersions());
    }

    public function testImportsMovesWithFrenchAndEnglishData(): void
    {
        $this->runImport();

        $move = $this->em->find(Move::class, 85);
        self::assertNotNull($move);
        self::assertSame('thunderbolt', $move->getSlug());
        self::assertSame('Tonnerre', $move->getNameFr());
        self::assertSame('Thunderbolt', $move->getNameEn());
        self::assertSame('electric', $move->getType());
        self::assertSame('special', $move->getDamageClass());
        self::assertSame(90, $move->getPower());
        self::assertSame(100, $move->getAccuracy());
        self::assertSame(15, $move->getPp());
        // The last French text, with the line breaks of the games replaced by spaces
        self::assertSame('Texte récent de Tonnerre.', $move->getDescriptionFr());
        self::assertSame('Recent Thunderbolt text.', $move->getDescriptionEn());
    }

    public function testStatusMoveHasNoPower(): void
    {
        $this->runImport();

        $move = $this->em->find(Move::class, 45);
        self::assertSame('status', $move?->getDamageClass());
        self::assertNull($move->getPower());
    }

    public function testRunningTheImportTwiceDoesNotDuplicate(): void
    {
        $this->runImport();
        $tester = $this->runImport();

        $tester->assertCommandIsSuccessful();
        self::assertSame(2, $this->em->getRepository(Move::class)->count([]));
        self::assertSame(1, $this->em->getRepository(VersionGroup::class)->count([]));
    }

    public function testFailedMoveIsReportedAndOthersAreImported(): void
    {
        $this->api->status('move/45/', 500);

        $tester = $this->runImport();

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('1 error', $tester->getDisplay());
        self::assertNotNull($this->em->find(Move::class, 85));
        self::assertGreaterThan(0, $this->servicesResetter->count);
    }

    private function runImport(): CommandTester
    {
        $importer = new MoveImporter(new PokeApiClient($this->api->client()), $this->em);
        $tester = new CommandTester(new ImportMovesCommand($importer, $this->servicesResetter));
        $tester->execute([]);

        return $tester;
    }

    /**
     * @param array<string, string> $names name by language code
     *
     * @return list<array<string, mixed>>
     */
    private static function names(array $names): array
    {
        $result = [];
        foreach ($names as $language => $name) {
            $result[] = ['name' => $name, 'language' => ['name' => $language, 'url' => self::API.'language/0/']];
        }

        return $result;
    }

    /**
     * @param array<string, string> $names
     *
     * @return array<string, mixed>
     */
    private static function move(int $id, string $slug, array $names, string $type, string $damageClass, ?int $power, ?int $accuracy, int $pp): array
    {
        $name = $names['fr'];

        return [
            'id' => $id,
            'name' => $slug,
            'names' => self::names($names),
            'type' => ['name' => $type, 'url' => self::API.'type/0/'],
            'damage_class' => ['name' => $damageClass, 'url' => self::API.'move-damage-class/0/'],
            'power' => $power,
            'accuracy' => $accuracy,
            'pp' => $pp,
            'flavor_text_entries' => [
                ['flavor_text' => "Ancien texte\nde $name.", 'language' => ['name' => 'fr', 'url' => ''], 'version_group' => ['name' => 'red-blue', 'url' => '']],
                ['flavor_text' => "Texte récent\nde $name.", 'language' => ['name' => 'fr', 'url' => ''], 'version_group' => ['name' => 'scarlet-violet', 'url' => '']],
                ['flavor_text' => "Recent\f{$names['en']} text.", 'language' => ['name' => 'en', 'url' => ''], 'version_group' => ['name' => 'scarlet-violet', 'url' => '']],
            ],
        ];
    }
}
