<?php

namespace App\Tests\Controller;

use App\Entity\Card;
use App\Entity\CardSet;
use App\Entity\Move;
use App\Entity\Pokemon;
use App\Entity\VersionGroup;
use App\Tests\Support\DatabaseWebTestCase;
use App\Tests\Support\PokemonFactory;
use Symfony\Component\DomCrawler\Crawler;

final class PokemonShowTest extends DatabaseWebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $pichu = PokemonFactory::create(172, 'pichu', 'Pichu', 'Pichu', ['electric'], 2);
        $pichu->updateEvolution(10, null, null);

        $pikachu = PokemonFactory::create(25, 'pikachu', 'Pikachu', 'Pikachu', ['electric']);
        $pikachu->updateDetails(
            genusFr: 'Pokémon Souris',
            genusEn: 'Mouse Pokémon',
            descriptions: [
                'red' => ['fr' => 'Texte des premiers jeux.', 'en' => 'First games text.'],
                'blue' => ['fr' => 'Texte des premiers jeux.', 'en' => 'First games text.'],
                'yellow' => ['fr' => 'Texte de Jaune.', 'en' => null],
                'x' => ['fr' => null, 'en' => 'Only in English.'],
            ],
            learnset: [
                'red-blue' => [[84, 'level-up', 1], [85, 'machine', 0], [86, 'level-up', 9]],
                'scarlet-violet' => [[85, 'level-up', 26], [84, 'level-up', 1], [999, 'egg', 0]],
            ],
        );
        $pikachu->updateEvolution(10, 172, ['trigger' => 'level-up', 'min_happiness' => 220]);

        $raichu = PokemonFactory::create(26, 'raichu', 'Raichu', 'Raichu', ['electric'], stats: [
            'hp' => 59, 'attack' => 60, 'defense' => 89, 'special-attack' => 90, 'special-defense' => 119, 'speed' => 120,
        ]);
        $raichu->updateEvolution(10, 25, [
            'trigger' => 'use-item',
            'item' => 'thunder-stone',
            'item_name' => ['fr' => 'Pierre Foudre', 'en' => 'Thunder Stone'],
        ]);

        foreach ([$pichu, $pikachu, $raichu] as $pokemon) {
            $this->em->persist($pokemon);
        }

        $this->em->persist(self::versionGroup(1, 'red-blue', 1, 1, [['red', 'Rouge', 'Red'], ['blue', 'Bleu', 'Blue']]));
        $this->em->persist(self::versionGroup(2, 'yellow', 1, 2, [['yellow', 'Jaune', 'Yellow']]));
        $this->em->persist(self::versionGroup(15, 'x-y', 6, 15, [['x', 'X', 'X'], ['y', 'Y', 'Y']]));
        $this->em->persist(self::versionGroup(25, 'scarlet-violet', 9, 27, [['scarlet', 'Écarlate', 'Scarlet'], ['violet', 'Violet', 'Violet']]));

        $this->em->persist(self::move(84, 'thunder-shock', 'Éclair', 'special', 40));
        $this->em->persist(self::move(85, 'thunderbolt', 'Tonnerre', 'special', 90));
        $this->em->persist(self::move(86, 'thunder-wave', 'Cage-Éclair', 'status', null));

        $base = (new CardSet('base1'))->setNameFr('Set de Base')->setReleaseDate(new \DateTimeImmutable('1999-01-09'));
        $vivid = (new CardSet('swsh4'))->setNameFr('Voltage Éclatant')->setReleaseDate(new \DateTimeImmutable('2020-11-13'));
        $this->em->persist($base);
        $this->em->persist($vivid);
        $this->em->persist((new Card('base1-58', $base, '58'))->setNameFr('Pikachu')->setImageFr('https://assets.test/fr/base1/58')->replacePokemons([$pikachu]));
        $this->em->persist((new Card('swsh4-170', $vivid, '170'))->setNameEn('Pikachu VMAX')->setImageEn('https://assets.test/en/swsh4/170')->replacePokemons([$pikachu]));
        $this->em->persist((new Card('base1-14', $base, '14'))->setNameFr('Raichu')->replacePokemons([$raichu]));

        $this->em->flush();
    }

    public function testShowsIdentitySizeAndStats(): void
    {
        $crawler = $this->client->request('GET', '/pokedex/25');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Pikachu');
        self::assertSelectorTextContains('.pokemon-header__number', 'n° 0025');
        self::assertSelectorTextContains('.pokemon-header__genus', 'Pokémon Souris');
        self::assertSelectorTextContains('.pokemon-header .type-badge', 'Électrik');
        self::assertSelectorTextContains('.pokemon-size', '0,4 m');
        self::assertSelectorTextContains('.pokemon-size', '6,0 kg');
        self::assertSame(
            ['PV 35', 'Attaque 55', 'Défense 40', 'Attaque Spéciale 50', 'Défense Spéciale 50', 'Vitesse 90'],
            $crawler->filter('.stat')->each(static fn (Crawler $row): string => $row->filter('.stat__label')->text().' '.$row->filter('.stat__value')->text()),
        );
        self::assertSelectorTextContains('.stat-total', '320');
    }

    public function testColorsEachStatByItsValue(): void
    {
        $crawler = $this->client->request('GET', '/pokedex/26');

        self::assertSame(
            ['stat--low', 'stat--medium', 'stat--medium', 'stat--high', 'stat--high', 'stat--max'],
            $crawler->filter('.stat')->each(static fn (Crawler $row): string => trim(str_replace('stat ', '', $row->attr('class') ?? ''))),
        );
    }

    public function testGroupsIdenticalDescriptionsAndFallsBackToEnglish(): void
    {
        $crawler = $this->client->request('GET', '/pokedex/25');

        self::assertSame(
            ['Rouge, Bleu', 'Jaune', 'X'],
            $crawler->filter('.description__versions')->each(static fn (Crawler $versions): string => $versions->text()),
        );
        self::assertSame('Texte des premiers jeux.', $crawler->filter('.description__text')->first()->text());
        self::assertSame('en', $crawler->filter('.description__text')->last()->attr('lang'));
    }

    public function testShowsTheEvolutionFamilyWithConditions(): void
    {
        $crawler = $this->client->request('GET', '/pokedex/25');

        self::assertSame(
            ['Pichu', 'Pikachu', 'Raichu'],
            $crawler->filter('.evolution__name')->each(static fn (Crawler $name): string => $name->text()),
        );
        self::assertSelectorTextContains('.evolution--current .evolution__name', 'Pikachu');
        self::assertSame(
            ['Montée de niveau · Bonheur ≥ 220', 'Pierre Foudre'],
            $crawler->filter('.evolution__condition')->each(static fn (Crawler $condition): string => $condition->text()),
        );
        self::assertSame('/pokedex/26', $crawler->filter('.evolution a')->last()->attr('href'));
    }

    public function testShowsTheTypeWeaknessesResistancesAndImmunities(): void
    {
        $crawler = $this->client->request('GET', '/pokedex/25');

        self::assertSame(['×2 Sol', '×½ Vol Acier Électrik'], $this->typeDefenseRows($crawler));
        self::assertSelectorTextContains('.type-defenses__immunities', 'Aucune');
    }

    public function testCombinesTheMultipliersOfBothTypes(): void
    {
        $this->em->persist(PokemonFactory::create(212, 'scizor', 'Cizayox', 'Scizor', ['bug', 'steel'], 2));
        $this->em->flush();

        $crawler = $this->client->request('GET', '/pokedex/212');

        // Fighting, flying, ground and rock are weak against one type and resisted by the other: they cancel out
        self::assertSame(
            ['×4 Feu', '×½ Normal Insecte Acier Psy Glace Dragon Fée', '×¼ Plante', '×0 Poison'],
            $this->typeDefenseRows($crawler),
        );
    }

    public function testShowsTheMovesOfTheLatestGameByDefault(): void
    {
        $crawler = $this->client->request('GET', '/pokedex/25');

        self::assertSame('scarlet-violet', $crawler->filter('select[name=jeu] option[selected]')->attr('value'));
        self::assertSame(['Génération 1', 'Génération 9'], $crawler->filter('select[name=jeu] optgroup')->each(static fn (Crawler $group): ?string => $group->attr('label')));
        self::assertSame([['1', 'Éclair'], ['26', 'Tonnerre']], $this->moveRows($crawler, 'level-up'));
        // A move that is not imported keeps its id
        self::assertSame([['', 'Attaque n° 999']], $this->moveRows($crawler, 'egg'));
    }

    public function testDefaultGameIsTheLatestOneWithLevelUpMoves(): void
    {
        // A newer game without level-up moves, such as Pokémon Champions
        $this->em->persist(self::versionGroup(32, 'champions', 9, 32, [['champions', 'Champions', 'Champions']]));
        $pikachu = $this->em->find(Pokemon::class, 25);
        $pikachu->updateDetails($pikachu->getGenusFr(), $pikachu->getGenusEn(), $pikachu->getDescriptions(), $pikachu->getLearnset() + [
            'champions' => [[85, 'train', 0]],
        ]);
        $this->em->flush();

        $crawler = $this->client->request('GET', '/pokedex/25');

        self::assertSame('scarlet-violet', $crawler->filter('select[name=jeu] option[selected]')->attr('value'));
        self::assertContains('champions', $crawler->filter('select[name=jeu] option')->each(static fn (Crawler $option): ?string => $option->attr('value')));
    }

    public function testShowsTheMovesOfTheChosenGame(): void
    {
        $crawler = $this->client->request('GET', '/pokedex/25?jeu=red-blue');

        self::assertSame('red-blue', $crawler->filter('select[name=jeu] option[selected]')->attr('value'));
        self::assertSame([['1', 'Éclair'], ['9', 'Cage-Éclair']], $this->moveRows($crawler, 'level-up'));
        self::assertSame([['', 'Tonnerre']], $this->moveRows($crawler, 'machine'));
        $thunderbolt = $crawler->filter('.moves--machine tbody tr')->first();
        self::assertSame('Électrik', $thunderbolt->filter('.type-badge')->text());
        self::assertSame('Spéciale', $thunderbolt->filter('.move__class')->text());
        self::assertSame('90', $thunderbolt->filter('.move__power')->text());
        self::assertSelectorTextContains('.moves--machine h3', 'Capsule');
    }

    public function testFallsBackToTheDefaultGameForAnUnknownGame(): void
    {
        $crawler = $this->client->request('GET', '/pokedex/25?jeu=nope');

        self::assertResponseIsSuccessful();
        self::assertSame('scarlet-violet', $crawler->filter('select[name=jeu] option[selected]')->attr('value'));
    }

    public function testShowsAMessageWhenThePokemonHasNoMoves(): void
    {
        $this->client->request('GET', '/pokedex/26');

        self::assertSelectorTextContains('.moves-empty', 'Aucune attaque');
    }

    public function testShowsTheLinkedCardsNewestFirst(): void
    {
        $crawler = $this->client->request('GET', '/pokedex/25');

        self::assertSame(
            ['Pikachu VMAX', 'Pikachu'],
            $crawler->filter('.tcg-card__name')->each(static fn (Crawler $name): string => $name->text()),
        );
        self::assertSame('https://assets.test/en/swsh4/170/low.webp', $crawler->filter('.tcg-card img')->first()->attr('src'));
        self::assertSelectorTextContains('.tcg-card__set', 'Voltage Éclatant · 170');
    }

    public function testLinksToThePreviousAndNextPokemon(): void
    {
        $crawler = $this->client->request('GET', '/pokedex/26');

        self::assertSame('/pokedex/25', $crawler->filter('.pokemon-nav__previous')->attr('href'));
        self::assertSame('/pokedex/172', $crawler->filter('.pokemon-nav__next')->attr('href'));
        self::assertSelectorExists('nav.panel.pokemon-nav');
        self::assertSelectorTextContains('.pokemon-nav__previous', 'Pikachu');
        self::assertSelectorTextNotContains('.pokemon-nav__previous', '0025');
        self::assertSelectorTextContains('.pokemon-nav__next', 'Pichu');
        self::assertSelectorTextNotContains('.pokemon-nav__next', '0172');
        self::assertSame('https://sprites.test/25.png', $crawler->filter('.pokemon-nav__previous img')->attr('src'));
        self::assertSame('https://sprites.test/172.png', $crawler->filter('.pokemon-nav__next img')->attr('src'));
        self::assertSelectorTextSame('.pokemon-nav__previous .pokemon-nav__name', 'Pikachu');
        self::assertSelectorTextSame('.pokemon-nav__next .pokemon-nav__name', 'Pichu');
        self::assertSelectorTextNotContains('.pokemon-nav', 'Pokédex');
    }

    public function testHasNoPreviousLinkOnTheFirstPokemonNorNextLinkOnTheLast(): void
    {
        $this->client->request('GET', '/pokedex/25');

        self::assertSelectorNotExists('.pokemon-nav__previous');
        self::assertSelectorExists('.pokemon-nav__next');

        $this->client->request('GET', '/pokedex/172');

        self::assertSelectorExists('.pokemon-nav__previous');
        self::assertSelectorNotExists('.pokemon-nav__next');
    }

    public function testUnknownPokemonIsNotFound(): void
    {
        $this->client->request('GET', '/pokedex/99999');

        self::assertResponseStatusCodeSame(404);
    }

    /**
     * @return list<array{0: string, 1: string}> level and name of each move of a learn method
     */
    private function moveRows(Crawler $crawler, string $method): array
    {
        return $crawler->filter(".moves--$method tbody tr")->each(static fn (Crawler $row): array => [
            $row->filter('.move__level')->count() > 0 ? $row->filter('.move__level')->text() : '',
            $row->filter('.move__name')->text(),
        ]);
    }

    /**
     * @return list<string> each multiplier followed by the names of its types
     */
    private function typeDefenseRows(Crawler $crawler): array
    {
        return $crawler->filter('.type-defense')->each(static fn (Crawler $row): string => implode(' ', [
            $row->filter('.type-defense__multiplier')->text(),
            ...$row->filter('.type-badge')->each(static fn (Crawler $badge): string => $badge->text()),
        ]));
    }

    /**
     * @param list<array{0: string, 1: string, 2: string}> $versions slug, French and English names
     */
    private static function versionGroup(int $id, string $slug, int $generation, int $order, array $versions): VersionGroup
    {
        $group = new VersionGroup($id);
        $group->update($slug, $generation, $order, array_map(
            static fn (array $version): array => ['slug' => $version[0], 'nameFr' => $version[1], 'nameEn' => $version[2]],
            $versions,
        ));

        return $group;
    }

    private static function move(int $id, string $slug, string $nameFr, string $damageClass, ?int $power): Move
    {
        $move = new Move($id);
        $move->update($slug, $nameFr, $slug, 'electric', $damageClass, $power, 100, 15, null, null);

        return $move;
    }
}
