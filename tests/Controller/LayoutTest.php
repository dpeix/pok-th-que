<?php

namespace App\Tests\Controller;

use App\Tests\Support\DatabaseWebTestCase;
use Symfony\Component\BrowserKit\Cookie;

final class LayoutTest extends DatabaseWebTestCase
{
    public function testMenuIsExpandedWithoutCookie(): void
    {
        $this->client->request('GET', '/pokedex');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.site-header--collapsed');
        self::assertSelectorExists('.site-header__toggle[aria-expanded="true"]');
    }

    public function testMenuIsCollapsedWhenTheCookieSaysSo(): void
    {
        $this->client->getCookieJar()->set(new Cookie('menu', 'collapsed'));
        $this->client->request('GET', '/pokedex');

        self::assertSelectorExists('.site-header.site-header--collapsed');
        self::assertSelectorExists('.site-header__toggle[aria-expanded="false"]');
    }

    public function testMenuIsExpandedWithAnUnknownCookieValue(): void
    {
        $this->client->getCookieJar()->set(new Cookie('menu', 'foo'));
        $this->client->request('GET', '/pokedex');

        self::assertSelectorNotExists('.site-header--collapsed');
        self::assertSelectorExists('.site-header__toggle[aria-expanded="true"]');
    }

    public function testMenuLinksHaveAnIconAndKeepTheirLabel(): void
    {
        $crawler = $this->client->request('GET', '/pokedex');

        $brand = $crawler->filter('.site-header__brand');
        self::assertCount(1, $brand->filter('svg'));
        self::assertSame('Pokéthèque', $brand->text());

        $pokedex = $crawler->filter('.site-header__nav a[href="/pokedex"]');
        self::assertCount(1, $pokedex->filter('svg'));
        self::assertSame('Pokédex', $pokedex->text());
    }
}
