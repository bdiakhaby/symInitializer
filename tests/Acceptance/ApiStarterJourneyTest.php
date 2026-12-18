<?php

declare(strict_types=1);

namespace App\Tests\Acceptance;

use App\Catalog\Application\Query\GetStarterVersionHandler;
use App\Generation\Application\Engine\ProjectGenerator;
use App\Generation\Domain\Model\CommitMode;
use App\Generation\Domain\Model\GenerationRequest;
use App\Generation\Domain\Model\GenerationStatus;
use App\Generation\Domain\Model\ProjectSettings;
use App\Generation\Domain\Port\GenerationRepository;
use App\Tests\Support\ApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use ZipArchive;

/**
 * Starter API de bout en bout dans l'interface : choix du frontend et de sa version à l'étape Projet,
 * chemin rapide, récapitulatif, génération jusqu'à « Votre projet est prêt », contenu de l'archive.
 */
final class ApiStarterJourneyTest extends ApplicationTestCase
{
    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function frontends(): iterable
    {
        yield 'Angular' => ['angular', 'angular_version', 'Symfony API + Angular', '"@angular/core": "^21.0.0"'];
        yield 'React' => ['react', 'react_version', 'Symfony API + React', '"react": "^19.2.7"'];
    }

    #[DataProvider('frontends')]
    public function testGenerationFromTheWizardSucceeds(string $frontend, string $versionOption, string $name, string $dependency): void
    {
        $this->loginAs($this->createUser($frontend.'@example.com'));
        $this->client->request('GET', '/wizard/symfony-api-spa?reset=1');
        $crawler = $this->client->followRedirect();

        // Les versions sont choisies à l'étape principale : Symfony, et Angular ou React.
        self::assertCount(1, $crawler->filter('input[name="form[stack][symfony_version]"][checked]'));
        self::assertCount(1, $crawler->filter('input[name="form[stack]['.$versionOption.']"][checked]'));

        $this->client->submitForm('Réglages recommandés', ['form[name]' => 'mon-api', 'form[vendor]' => 'acme', 'form[stack][frontend]' => $frontend]);
        $this->client->followRedirect();
        self::assertSelectorTextSame('[data-starter-name]', $name);

        $this->client->submitForm('Générer le projet');
        $location = (string) $this->client->getResponse()->headers->get('Location');
        $id = substr($location, -36);
        $generation = static::getContainer()->get(GenerationRepository::class)->byId($id);
        self::assertNotNull($generation);
        self::assertSame(GenerationStatus::Succeeded, $generation->status(), json_encode([$generation->error(), $generation->steps()], \JSON_UNESCAPED_UNICODE) ?: '');

        $this->client->request('GET', $location);
        self::assertSelectorTextContains('main', 'Votre projet est prêt');
        self::assertSelectorTextContains('main', $name);

        $zip = new ZipArchive();
        self::assertTrue($zip->open($generation->projects()[0]['archive']));
        self::assertStringContainsString($dependency, (string) $zip->getFromName('mon-api/frontend/package.json'));
        self::assertNotFalse($zip->locateName('mon-api/backend/composer.json'));
        $zip->close();
    }

    /** Une demande enregistrée avant l'ajout d'une option au starter reçoit sa valeur par défaut au lieu d'échouer. */
    public function testARequestMissingANewOptionStillGenerates(): void
    {
        $container = static::getContainer();
        $starter = $container->get(GetStarterVersionHandler::class)('symfony-api-spa');
        $options = $starter->resolveOptions(['frontend' => 'react']);
        unset($options['react_version'], $options['angular_version']);
        $request = new GenerationRequest('symfony-api-spa', $starter->version, new ProjectSettings('ancien', '', 'acme', 'ancien'), $options, CommitMode::LocalOnly);

        $outcome = $container->get(ProjectGenerator::class)->generate($starter, $request, $this->temporaryDirectory());

        self::assertStringContainsString('"react": "^19.2.7"', (string) file_get_contents($outcome->projects[0]->directory.'/frontend/package.json'));
    }
}
