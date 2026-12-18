<?php

declare(strict_types=1);

namespace App\Tests\Functional\Generation;

use App\Catalog\Application\Query\GetStarterVersionHandler;
use App\Generation\Domain\Model\CommitMode;
use App\Generation\Domain\Model\Generation;
use App\Generation\Domain\Model\GenerationRequest;
use App\Generation\Domain\Model\ProjectSettings;
use App\Generation\Domain\Port\GenerationRepository;
use App\Tests\Support\ApplicationTestCase;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Le starter API affiche le frontend choisi (« Symfony API + Angular » ou « + React ») partout
 * où le starter configuré apparaît : récapitulatif, suivi/résultat, historique. Le catalogue garde le nom générique.
 */
final class StarterDisplayNameTest extends ApplicationTestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function frontends(): iterable
    {
        yield 'Angular' => ['angular', 'Symfony API + Angular', 'Symfony API + React'];
        yield 'React' => ['react', 'Symfony API + React', 'Symfony API + Angular'];
    }

    #[DataProvider('frontends')]
    public function testRecapShowsTheChosenFrontend(string $frontend, string $expected, string $other): void
    {
        $this->loginAs($this->createUser($frontend.'-recap@example.com'));
        $this->client->request('GET', '/wizard/symfony-api-spa?reset=1');
        $this->client->followRedirect();
        $this->client->submitForm('Continuer', ['form[name]' => 'mon-api', 'form[vendor]' => 'acme', 'form[stack][frontend]' => $frontend]);
        $this->client->followRedirect();
        $this->client->submitForm('Continuer');
        $this->client->followRedirect();
        $this->client->submitForm('Continuer', ['form[mode]' => 'local']);
        $this->client->followRedirect();

        self::assertRouteSame('generation_wizard_recap');
        self::assertSelectorTextSame('[data-starter-name]', $expected);
        self::assertSelectorTextNotContains('main', $other);
        self::assertSelectorTextNotContains('main', 'Angular ou React');
        // La version du framework choisi figure au récapitulatif, celle de l'autre framework non.
        self::assertSelectorTextContains('main', 'angular' === $frontend ? 'Angular 21' : 'React 19');
        self::assertSelectorTextNotContains('main', 'angular' === $frontend ? 'Version de React' : "Version d'Angular");
    }

    #[DataProvider('frontends')]
    public function testGenerationPageAndHistoryShowTheChosenFrontend(string $frontend, string $expected, string $other): void
    {
        $user = $this->createUser($frontend.'-historique@example.com');
        $this->loginAs($user);
        $container = static::getContainer();
        $options = $container->get(GetStarterVersionHandler::class)('symfony-api-spa')->resolveOptions(['frontend' => $frontend]);
        $id = '0193f0b4-0000-7000-8000-00000000000'.('react' === $frontend ? '2' : '1');
        $request = new GenerationRequest('symfony-api-spa', '1.0.0', new ProjectSettings('mon-api', '', 'acme', 'mon-api'), $options, CommitMode::LocalOnly);
        $container->get(GenerationRepository::class)->save(Generation::requested($id, $user->id(), $request, new DateTimeImmutable()));

        $this->client->request('GET', '/generations/'.$id);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('header [data-starter-name]', $expected);
        self::assertSelectorTextNotContains('main', $other);

        $this->client->request('GET', '/generations');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('table [data-starter-name]', $expected);
    }

    /**
     * Étape 1 : le titre et le panneau « Vos choix » portent les données nécessaires au contrôleur Stimulus
     * live-choice, qui les met à jour dès qu'on change de frontend, avant de valider l'étape.
     */
    public function testProjectStepExposesLiveChoiceData(): void
    {
        $this->loginAs($this->createUser('live-choice@example.com'));
        $this->client->request('GET', '/wizard/symfony-api-spa?reset=1');
        $crawler = $this->client->followRedirect();

        $root = $crawler->filter('[data-controller="live-choice"]');
        self::assertCount(1, $root);
        self::assertSame('frontend', $root->attr('data-live-choice-name-option-value'));
        $names = json_decode((string) $root->attr('data-live-choice-names-value'), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame(['angular' => 'Symfony API + Angular', 'react' => 'Symfony API + React'], $names);
        self::assertCount(2, $crawler->filter('[data-live-choice-target="name"]'), 'Titre et panneau « Vos choix ».');

        // Les deux lignes de version existent ; seule celle du frontend par défaut est visible.
        $react = $crawler->filter('[data-live-choice-target="row"][data-option="react_version"]');
        $angular = $crawler->filter('[data-live-choice-target="row"][data-option="angular_version"]');
        self::assertCount(1, $react);
        self::assertCount(1, $angular);
        self::assertNotNull($react->attr('hidden'), 'Version de React masquée tant qu’Angular est choisi.');
        self::assertNull($angular->attr('hidden'));
        self::assertSame(['frontend' => ['react']], json_decode((string) $react->attr('data-visible-when'), true, flags: \JSON_THROW_ON_ERROR));
        self::assertStringContainsString('React 19', (string) $react->attr('data-labels'));
    }

    public function testCatalogKeepsTheGenericName(): void
    {
        $this->client->request('GET', '/starters/symfony-api-spa');

        self::assertSelectorTextContains('h1', 'Symfony API + Angular ou React');
    }
}
