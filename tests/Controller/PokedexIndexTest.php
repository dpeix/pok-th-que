<?php

namespace App\Tests\Controller;

use App\Tests\Support\DatabaseWebTestCase;
use App\Tests\Support\PokemonFactory;
use Symfony\Component\DomCrawler\Crawler;

final class PokedexIndexTest extends DatabaseWebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Persisted out of Pokédex order: the page sorts them
        $this->em->persist(PokemonFactory::create(152, 'chikorita', 'Germignon', 'Chikorita', ['grass'], 2));
        $this->em->persist(PokemonFactory::create(25, 'pikachu', 'Pikachu', 'Pikachu', ['electric']));
        $this->em->persist(PokemonFactory::create(1, 'bulbasaur', 'Bulbizarre', 'Bulbasaur', ['grass', 'poison']));
        $this->em->persist(PokemonFactory::create(133, 'eevee', 'Évoli', 'Eevee', ['normal']));
        $this->em->flush();
    }

    public function testHomeRedirectsToThePokedex(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseRedirects('/pokedex');
    }

    public function testListsAllPokemonInPokedexOrder(): void
    {
        $crawler = $this->client->request('GET', '/pokedex');

        self::assertResponseIsSuccessful();
        self::assertSame(['Bulbizarre', 'Pikachu', 'Évoli', 'Germignon'], $this->names($crawler));
        self::assertSelectorTextContains('.pokedex-count', '4 Pokémon');
        $bulbasaur = $crawler->filter('.pokemon-card')->first();
        self::assertSame('/pokedex/1', $bulbasaur->filter('a')->attr('href'));
        self::assertSame('n° 0001', $bulbasaur->filter('.pokemon-card__number')->text());
        self::assertSame(['Plante', 'Poison'], $bulbasaur->filter('.type-badge')->each(static fn ($badge) => $badge->text()));
        self::assertSame('https://sprites.test/1.png', $bulbasaur->filter('img')->attr('src'));
    }

    public function testSearchesFrenchAndEnglishNamesIgnoringCaseAndAccents(): void
    {
        self::assertSame(['Pikachu'], $this->names($this->client->request('GET', '/pokedex?q=PIKA')));
        self::assertSame(['Bulbizarre'], $this->names($this->client->request('GET', '/pokedex?q=bulbasaur')));
        self::assertSame(['Évoli'], $this->names($this->client->request('GET', '/pokedex?q=evoli')));
    }

    public function testFiltersByGenerationAndType(): void
    {
        self::assertSame(['Germignon'], $this->names($this->client->request('GET', '/pokedex?generation=2')));
        self::assertSame(['Bulbizarre', 'Germignon'], $this->names($this->client->request('GET', '/pokedex?type=grass')));
        self::assertSame(['Bulbizarre'], $this->names($this->client->request('GET', '/pokedex?type=grass&generation=1')));
    }

    public function testFilterFormKeepsTheSelectedValues(): void
    {
        $crawler = $this->client->request('GET', '/pokedex?q=bulbi&generation=1&type=grass');

        self::assertSame('bulbi', $crawler->filter('input[name=q]')->attr('value'));
        self::assertSame('1', $crawler->filter('select[name=generation] option[selected]')->attr('value'));
        self::assertSame('grass', $crawler->filter('select[name=type] option[selected]')->attr('value'));
        // The type list is built from the imported Pokémon and labelled in French
        self::assertContains('Électrik', $crawler->filter('select[name=type] option')->each(static fn ($option) => $option->text()));
    }

    public function testShowsAMessageWhenNothingMatches(): void
    {
        $crawler = $this->client->request('GET', '/pokedex?q=zzz');

        self::assertResponseIsSuccessful();
        self::assertSame([], $this->names($crawler));
        self::assertSelectorTextContains('.pokedex-empty', 'Aucun Pokémon');
    }

    /**
     * @return list<string>
     */
    private function names(Crawler $crawler): array
    {
        return $crawler->filter('.pokemon-card__name')->each(static fn ($name) => $name->text());
    }
}
