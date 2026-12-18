<?php

declare(strict_types=1);

namespace App\Tests\Functional\Catalog;

use App\Tests\Support\ApplicationTestCase;

/** UC-02 / AC-01 : catalogue public des starters. */
final class CatalogTest extends ApplicationTestCase
{
    public function testHomeAndCatalogListTheStarters(): void
    {
        foreach (['/', '/starters'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('main', 'Symfony + Twig');
        }
    }

    public function testStarterPageShowsVersionOptionsAndArchitecture(): void
    {
        $this->client->request('GET', '/starters/symfony-twig');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', '1.0.0');
        self::assertSelectorTextContains('main', 'Hexagonale');
        self::assertSelectorTextContains('main', 'PostgreSQL');
    }

    public function testUnknownStarterIs404(): void
    {
        $this->client->request('GET', '/starters/inexistant');
        self::assertResponseStatusCodeSame(404);
    }

    public function testHealthCheck(): void
    {
        $this->client->request('GET', '/health');
        self::assertResponseIsSuccessful();
    }
}
