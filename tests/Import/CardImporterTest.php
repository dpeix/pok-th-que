<?php

namespace App\Tests\Import;

use App\Api\TcgdexClient;
use App\Command\ImportCardsCommand;
use App\Entity\Card;
use App\Entity\CardSet;
use App\Entity\Pokemon;
use App\Import\CardImporter;
use App\Tests\Support\DatabaseTestCase;
use App\Tests\Support\ResetCounter;
use App\Tests\Support\RoutedMockClient;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class CardImporterTest extends DatabaseTestCase
{
    private RoutedMockClient $api;

    private ResetCounter $servicesResetter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->servicesResetter = new ResetCounter();

        $this->api = new RoutedMockClient('https://api.tcgdex.net/v2/');
        $this->api
            ->json('en/sets', [['id' => 'swsh3', 'name' => 'Darkness Ablaze'], ['id' => 'base1', 'name' => 'Base Set']])
            ->json('fr/sets', [['id' => 'swsh3', 'name' => 'Ténèbres Embrasées'], ['id' => 'base1', 'name' => 'Set de Base']])
            ->json('en/sets/swsh3', self::set('swsh3', 'Darkness Ablaze', 'Sword & Shield', 'en', [
                'swsh3-1' => 'Pikachu V',
                'swsh3-2' => 'Professor\'s Research',
                'swsh3-3' => 'Mystery Mon',
            ]))
            ->json('fr/sets/swsh3', self::set('swsh3', 'Ténèbres Embrasées', 'Épée et Bouclier', 'fr', [
                'swsh3-1' => 'Pikachu V FR',
                'swsh3-2' => 'Recherches Professorales',
                'swsh3-3' => 'Mystère',
                'swsh3-200' => 'Carte exclusive FR',
            ]))
            ->json('en/cards/swsh3-1', self::pokemonCard('swsh3-1', 'Pikachu V', [25]))
            ->json('en/cards/swsh3-2', self::trainerCard('swsh3-2', 'Professor\'s Research'))
            ->json('en/cards/swsh3-3', self::pokemonCard('swsh3-3', 'Mystery Mon', [9999]))
            ->json('en/sets/base1', self::set('base1', 'Base Set', 'Base', 'en', ['base1-1' => 'Alakazam']))
            ->json('fr/sets/base1', self::set('base1', 'Set de Base', 'Base', 'fr', ['base1-1' => 'Alakazam']))
            ->json('en/cards/base1-1', self::pokemonCard('base1-1', 'Alakazam', [65]));
    }

    public function testImportsSetWithEnglishDetailsAndFrenchNames(): void
    {
        $tester = $this->runImport(['--set' => 'swsh3']);

        $tester->assertCommandIsSuccessful();
        $set = $this->em->find(CardSet::class, 'swsh3');
        self::assertNotNull($set);
        self::assertSame('Darkness Ablaze', $set->getNameEn());
        self::assertSame('Ténèbres Embrasées', $set->getNameFr());
        self::assertSame('swsh', $set->getSerieId());
        self::assertSame('Sword & Shield', $set->getSerieName());
        self::assertSame('2020-08-14', $set->getReleaseDate()?->format('Y-m-d'));
        self::assertSame('https://assets.tcgdex.net/en/swsh/swsh3/logo', $set->getLogoUrl());
        self::assertSame('https://assets.tcgdex.net/univ/swsh/swsh3/symbol', $set->getSymbolUrl());
        self::assertSame(201, $set->getCardCountTotal());
        self::assertSame(189, $set->getCardCountOfficial());

        $card = $this->em->find(Card::class, 'swsh3-1');
        self::assertNotNull($card);
        self::assertSame('swsh3', $card->getSet()->getId());
        self::assertSame('1', $card->getLocalId());
        self::assertSame('Pikachu V', $card->getNameEn());
        self::assertSame('Pikachu V FR', $card->getNameFr());
        self::assertSame('https://assets.tcgdex.net/en/swsh/swsh3/1', $card->getImageEn());
        self::assertSame('https://assets.tcgdex.net/fr/swsh/swsh3/1', $card->getImageFr());
        self::assertSame('Pokemon', $card->getCategory());
        self::assertSame('Holo Rare V', $card->getRarity());
        self::assertSame(190, $card->getHp());
        self::assertSame(['Lightning'], $card->getTypes());
        self::assertSame('Basic', $card->getStage());
        self::assertSame('Saki Hayashiro', $card->getIllustrator());
        self::assertSame([25], $card->getDexIds());
    }

    public function testLinksCardsToImportedPokemonOnly(): void
    {
        $this->em->persist(new Pokemon(25, 'pikachu'));
        $this->em->flush();

        $tester = $this->runImport(['--set' => 'swsh3']);

        $tester->assertCommandIsSuccessful();
        $this->em->clear();
        $pikachuCard = $this->em->find(Card::class, 'swsh3-1');
        self::assertSame([25], $pikachuCard?->getPokemons()->map(static fn (Pokemon $p): int => $p->getId())->getValues());
        $unknownCard = $this->em->find(Card::class, 'swsh3-3');
        self::assertSame([9999], $unknownCard?->getDexIds());
        self::assertCount(0, $unknownCard->getPokemons());
    }

    public function testImportsTrainerCardWithoutPokemonFields(): void
    {
        $this->runImport(['--set' => 'swsh3']);

        $card = $this->em->find(Card::class, 'swsh3-2');
        self::assertNotNull($card);
        self::assertSame('Trainer', $card->getCategory());
        self::assertNull($card->getHp());
        self::assertNull($card->getStage());
        self::assertSame([], $card->getTypes());
        self::assertSame([], $card->getDexIds());
    }

    public function testCreatesCardThatOnlyExistsInFrench(): void
    {
        $this->runImport(['--set' => 'swsh3']);

        $card = $this->em->find(Card::class, 'swsh3-200');
        self::assertNotNull($card);
        self::assertSame('Carte exclusive FR', $card->getNameFr());
        self::assertSame('https://assets.tcgdex.net/fr/swsh/swsh3/200', $card->getImageFr());
        self::assertNull($card->getNameEn());
        self::assertSame('200', $card->getLocalId());
    }

    public function testSetOptionOnlyRequestsThatSet(): void
    {
        $this->runImport(['--set' => 'swsh3']);

        self::assertNull($this->em->find(CardSet::class, 'base1'));
        foreach ($this->api->requestedPaths as $path) {
            self::assertStringNotContainsString('base1', $path);
        }
    }

    public function testImportsAllSetsWithoutSetOption(): void
    {
        $tester = $this->runImport();

        $tester->assertCommandIsSuccessful();
        self::assertSame(2, $this->em->getRepository(CardSet::class)->count([]));
        self::assertSame('Alakazam', $this->em->find(Card::class, 'base1-1')?->getNameEn());
    }

    public function testUnknownSetIsAnError(): void
    {
        $tester = $this->runImport(['--set' => 'nope']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('nope', $tester->getDisplay());
    }

    public function testRunningTheImportTwiceDoesNotDuplicate(): void
    {
        $this->runImport(['--set' => 'swsh3']);
        $tester = $this->runImport(['--set' => 'swsh3']);

        $tester->assertCommandIsSuccessful();
        self::assertSame(1, $this->em->getRepository(CardSet::class)->count([]));
        self::assertSame(4, $this->em->getRepository(Card::class)->count([]));
    }

    public function testFailedCardDetailIsReportedAndOtherCardsAreImported(): void
    {
        $this->api->status('en/cards/swsh3-2', 500);

        $tester = $this->runImport(['--set' => 'swsh3']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('1 error', $tester->getDisplay());
        self::assertSame('Pikachu V', $this->em->find(Card::class, 'swsh3-1')?->getNameEn());
        self::assertSame('Mystery Mon', $this->em->find(Card::class, 'swsh3-3')?->getNameEn());
    }

    public function testResetsServicesAfterEachSetOfEachLanguage(): void
    {
        $this->runImport();

        // 2 sets, imported in English then in French
        self::assertSame(4, $this->servicesResetter->count);
    }

    /**
     * @param array<string, string> $options
     */
    private function runImport(array $options = []): CommandTester
    {
        $importer = new CardImporter(new TcgdexClient($this->api->client()), $this->em);
        $tester = new CommandTester(new ImportCardsCommand($importer, $this->servicesResetter));
        $tester->execute($options);

        return $tester;
    }

    /**
     * @param array<string, string> $cards card name by card id
     *
     * @return array<string, mixed>
     */
    private static function set(string $id, string $name, string $serieName, string $language, array $cards): array
    {
        $briefs = [];
        foreach ($cards as $cardId => $cardName) {
            $localId = substr($cardId, \strlen($id) + 1);
            $briefs[] = ['id' => $cardId, 'localId' => $localId, 'name' => $cardName, 'image' => "https://assets.tcgdex.net/$language/swsh/$id/$localId"];
        }

        return [
            'cardCount' => ['official' => 189, 'total' => 201],
            'id' => $id,
            'name' => $name,
            'logo' => "https://assets.tcgdex.net/$language/swsh/$id/logo",
            'symbol' => "https://assets.tcgdex.net/univ/swsh/$id/symbol",
            'releaseDate' => '2020-08-14',
            'serie' => ['id' => 'swsh', 'name' => $serieName],
            'cards' => $briefs,
        ];
    }

    /**
     * @param list<int> $dexIds
     *
     * @return array<string, mixed>
     */
    private static function pokemonCard(string $id, string $name, array $dexIds): array
    {
        [$setId, $localId] = explode('-', $id, 2);

        return [
            'category' => 'Pokemon',
            'id' => $id,
            'illustrator' => 'Saki Hayashiro',
            'image' => "https://assets.tcgdex.net/en/swsh/$setId/$localId",
            'localId' => $localId,
            'name' => $name,
            'rarity' => 'Holo Rare V',
            'set' => ['id' => $setId],
            'dexId' => $dexIds,
            'hp' => 190,
            'types' => ['Lightning'],
            'stage' => 'Basic',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function trainerCard(string $id, string $name): array
    {
        [$setId, $localId] = explode('-', $id, 2);

        return [
            'category' => 'Trainer',
            'id' => $id,
            'illustrator' => 'Ryo Ueda',
            'image' => "https://assets.tcgdex.net/en/swsh/$setId/$localId",
            'localId' => $localId,
            'name' => $name,
            'rarity' => 'Uncommon',
            'set' => ['id' => $setId],
            'trainerType' => 'Supporter',
        ];
    }
}
