<?php

declare(strict_types=1);

namespace App\Tests\Acceptance;

use App\Generation\Application\Engine\ReadmeConformity;
use App\Generation\Domain\Model\GenerationStatus;
use App\Generation\Domain\Port\GenerationRepository;
use App\Generation\Domain\Port\SyncLogRepository;
use App\Tests\Support\ApplicationTestCase;
use App\Tests\Support\FakeGitHubApi;
use ZipArchive;

/**
 * Parcours complets de l'assistant (cahier des charges initial, §15) : mode A (local) et mode B (local + distant).
 * Le mode B s'exécute contre une API GitHub simulée et des dépôts nus locaux : le push git est réel.
 */
final class GenerationJourneyTest extends ApplicationTestCase
{
    /** AC-04 à AC-08 : mode A, projet livré en archive avec master et develop, rien de publié. */
    public function testModeALocalGenerationProducesADownloadableRepository(): void
    {
        $user = $this->createUser('alice@example.com');
        $this->loginAs($user);

        $id = $this->runWizard(['database' => 'mysql', 'containerization' => 'none'], 'local');

        $generation = static::getContainer()->get(GenerationRepository::class)->byId($id);
        self::assertNotNull($generation);
        self::assertSame(GenerationStatus::Succeeded, $generation->status(), json_encode([$generation->error(), $generation->steps()], \JSON_UNESCAPED_UNICODE) ?: '');
        self::assertSame('skipped', $generation->steps()['publish']['state'], 'Mode A : aucune publication.');
        self::assertSame([], FakeGitHubApi::$requests, 'Mode A : aucun appel à un fournisseur Git.');

        $this->client->request('GET', '/generations/'.$id);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'mon-projet');

        $this->client->request('GET', '/generations/'.$id.'/download/mon-projet');
        self::assertResponseIsSuccessful();
        $archive = $generation->projects()[0]['archive'];
        $zip = new ZipArchive();
        self::assertTrue($zip->open($archive));
        self::assertNotFalse($zip->locateName('mon-projet/composer.json'));
        self::assertNotFalse($zip->locateName('mon-projet/.githooks/pre-push'));
        self::assertNotFalse($zip->locateName('mon-projet/.git/refs/heads/develop'), 'Le dépôt livré contient develop.');
        self::assertNotFalse($zip->locateName('mon-projet/.git/refs/heads/master'), 'Le dépôt livré contient master.');
        self::assertFalse($zip->locateName('mon-projet/Dockerfile'), 'Option « sans Docker » respectée.');
        // AC-17 (adapté à la demande du porteur du projet) : README.md rempli avec les valeurs du projet, rubriques du modèle
        // conservées, aucune indication à compléter ; le modèle lui-même n'est pas livré.
        $readme = (string) $zip->getFromName('mon-projet/README.md');
        $reference = (string) file_get_contents(\dirname(__DIR__, 2).'/starters/_shared/README_template_projet.md');
        self::assertSame([], ReadmeConformity::problems($readme, $reference));
        self::assertStringContainsString('# Mon projet', $readme);
        self::assertStringContainsString('| Base de données | MySQL 8.4 |', $readme);
        self::assertStringContainsString('composer install', $readme, 'Option « sans Docker » : commandes locales.');
        self::assertFalse($zip->locateName('mon-projet/docs/README_template_projet.md'), 'Modèle de référence absent du projet.');
        $zip->close();

        $this->client->request('GET', '/generations');
        self::assertSelectorTextContains('main', 'mon-projet');
    }

    /** AC-09 à AC-15 : mode B, création du dépôt, publication de master et develop uniquement, protections et journal. */
    public function testModeBPublishesOnlyMasterAndDevelop(): void
    {
        $user = $this->createUser('bob@example.com');
        $this->loginAs($user);
        $this->connectGitHub();

        $id = $this->runWizard([], 'remote', ['namespace' => FakeGitHubApi::ORGANIZATION, 'action' => 'create', 'repository' => 'mon-depot']);

        $generation = static::getContainer()->get(GenerationRepository::class)->byId($id);
        self::assertNotNull($generation);
        self::assertSame(GenerationStatus::Succeeded, $generation->status(), json_encode([$generation->error(), $generation->steps()], \JSON_UNESCAPED_UNICODE) ?: '');
        self::assertSame('done', $generation->steps()['publish']['state']);

        $remote = 'acme/mon-depot';
        self::assertArrayHasKey($remote, FakeGitHubApi::$repositories, 'Dépôt créé chez le fournisseur.');
        $bare = substr((string) FakeGitHubApi::$repositories[$remote]['clone_url'], \strlen('file://'));
        [, $branches] = self::git($bare, ['for-each-ref', '--format=%(refname:short)', 'refs/heads/']);
        $branches = array_filter(explode("\n", trim($branches)));
        sort($branches);
        self::assertSame(['develop', 'master'], $branches, 'Seules master et develop sont publiées.');

        self::assertContains('POST https://api.github.com/repos/acme/mon-depot/rulesets', FakeGitHubApi::$requests, 'Ruleset serveur demandé.');
        self::assertContains('PUT https://api.github.com/repos/acme/mon-depot/branches/master/protection', FakeGitHubApi::$requests);

        $log = static::getContainer()->get(SyncLogRepository::class)->forGeneration($id);
        self::assertNotEmpty($log, 'Journal de synchronisation alimenté (AC-15).');
    }

    /** AC-16 : créer un dépôt qui existe déjà est refusé, sans rien lancer. */
    public function testCreatingAnAlreadyExistingRepositoryIsRefused(): void
    {
        $user = $this->createUser('carol@example.com');
        $this->loginAs($user);
        $this->connectGitHub();
        FakeGitHubApi::$repositories['acme/existant'] = [
            'id' => 9, 'name' => 'existant', 'owner' => ['login' => 'acme'], 'html_url' => 'https://github.com/acme/existant',
            'clone_url' => 'file:///nonexistent', 'private' => true, 'permissions' => ['push' => true],
        ];

        $this->client->request('GET', '/wizard/symfony-twig?reset=1');
        $this->client->followRedirect();
        $this->client->submitForm('Continuer', ['form[name]' => 'existant', 'form[vendor]' => 'acme', 'form[description]' => '']);
        $this->client->followRedirect();
        $this->client->submitForm('Continuer');
        $this->client->followRedirect();
        $this->client->submitForm('Continuer', ['form[mode]' => 'remote', 'form[provider]' => 'github']);
        $this->client->followRedirect();
        // Le dépôt existe : choisir « créer » doit être refusé au récapitulatif.
        $this->client->submitForm('Continuer', ['form[namespace]' => 'acme', 'form[action]' => 'create', 'form[repository]' => 'existant']);
        $this->client->followRedirect();

        self::assertSelectorTextContains('main', 'Bloquant');
        self::assertSelectorTextContains('main', 'existe déjà');

        // Même en forçant la confirmation, aucune génération n'est lancée.
        $this->client->submitForm('Générer le projet');
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'destination n\'est pas utilisable');
        self::assertSame([], static::getContainer()->get(GenerationRepository::class)->byOwner($user->id()));
    }

    /** AC-16 : un dépôt existant contenant déjà master ou develop est refusé sans rien écraser. */
    public function testExistingRepositoryWithMasterOrDevelopIsRefused(): void
    {
        $this->loginAs($this->createUser('frank@example.com'));
        $this->connectGitHub();
        FakeGitHubApi::$repositories['acme/occupe'] = [
            'id' => 10, 'name' => 'occupe', 'owner' => ['login' => 'acme'], 'html_url' => 'https://github.com/acme/occupe',
            'clone_url' => 'file:///nonexistent', 'private' => true, 'permissions' => ['push' => true],
        ];
        FakeGitHubApi::$branches['acme/occupe'] = ['main', 'develop'];

        $this->client->request('GET', '/wizard/symfony-twig?reset=1');
        $this->client->followRedirect();
        $this->client->submitForm('Continuer', ['form[name]' => 'occupe', 'form[vendor]' => 'acme']);
        $this->client->followRedirect();
        $this->client->submitForm('Continuer');
        $this->client->followRedirect();
        $this->client->submitForm('Continuer', ['form[mode]' => 'remote', 'form[provider]' => 'github']);
        $this->client->followRedirect();
        $this->client->submitForm('Continuer', ['form[namespace]' => 'acme', 'form[action]' => 'existing', 'form[repository]' => 'occupe']);
        $this->client->followRedirect();

        self::assertSelectorTextContains('main', 'Bloquant');
        self::assertSelectorTextContains('main', 'develop');
    }

    /** UC-08 : la génération d'un autre utilisateur est inaccessible. */
    public function testGenerationsAreIsolatedBetweenUsers(): void
    {
        $this->loginAs($this->createUser('owner@example.com'));
        $id = $this->runWizard([], 'local');

        $this->client->getCookieJar()->clear();
        $this->loginAs($this->createUser('intrus@example.com'));
        $this->client->request('GET', '/generations/'.$id);
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', '/generations/'.$id.'/download/mon-projet');
        self::assertResponseStatusCodeSame(404);
    }

    /** Chemin court : nom + vendor, réglages recommandés, récapitulatif directement (2 écrans jusqu'à la génération). */
    public function testRecommendedSettingsGoStraightToTheRecap(): void
    {
        $this->loginAs($this->createUser('fanny@example.com'));
        $this->client->request('GET', '/wizard/symfony-twig?reset=1');
        $this->client->followRedirect();
        $this->client->submitForm('Réglages recommandés', ['form[name]' => 'projet-rapide', 'form[vendor]' => 'acme']);

        self::assertResponseRedirects('/wizard/symfony-twig/recap');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'acme/projet-rapide');
        self::assertSelectorTextContains('main', 'PostgreSQL 17');
        self::assertSelectorTextContains('main', 'Mode A');
        self::assertSelectorTextContains('main', 'Symfony 8.2 — dernière version stable');
    }

    /**
     * Toutes les versions Symfony maintenues et testées sont proposées dès l'étape Projet (jamais repliées),
     * la dernière stable présélectionnée ; le chemin rapide respecte la version choisie.
     */
    public function testMaintainedSymfonyVersionsAreChosenAtTheProjectStep(): void
    {
        $this->loginAs($this->createUser('gael@example.com'));
        $this->client->request('GET', '/wizard/symfony-twig?reset=1');
        $crawler = $this->client->followRedirect();

        $versions = $crawler->filter('input[name="form[stack][symfony_version]"]');
        self::assertSame(['8.2', '8.1', '7.4'], $versions->each(static fn ($input): string => (string) $input->attr('value')));
        self::assertSame('8.2', $crawler->filter('input[name="form[stack][symfony_version]"][checked]')->attr('value'));
        self::assertCount(0, $crawler->filter('details.advanced input[name="form[stack][symfony_version]"]'), 'Jamais dans les options repliées.');

        $this->client->submitForm('Réglages recommandés', ['form[name]' => 'projet-lts', 'form[vendor]' => 'acme', 'form[stack][symfony_version]' => '7.4']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('main', 'Symfony 7.4 LTS');
    }

    /** Mode B sans compte connecté : refus explicite à l'étape Git. */
    public function testModeBRequiresAConnectedAccount(): void
    {
        $this->loginAs($this->createUser('dave@example.com'));
        $this->client->request('GET', '/wizard/symfony-twig?reset=1');
        $this->client->followRedirect();
        $this->client->submitForm('Continuer', ['form[name]' => 'mon-projet', 'form[vendor]' => 'acme']);
        $this->client->followRedirect();
        $this->client->submitForm('Continuer');
        $this->client->followRedirect();
        $this->client->submitForm('Continuer', ['form[mode]' => 'remote']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'exige un compte GitHub ou GitLab connecté');
    }

    /** Une combinaison d'options hors manifeste est refusée côté serveur. */
    public function testTamperedOptionIsRejected(): void
    {
        $this->loginAs($this->createUser('erin@example.com'));
        $this->client->request('GET', '/wizard/symfony-twig?reset=1');
        $this->client->followRedirect();
        $this->client->submitForm('Continuer', ['form[name]' => 'mon-projet', 'form[vendor]' => 'acme']);
        $this->client->followRedirect();
        $form = $this->client->getCrawler()->selectButton('Continuer')->form();
        $values = $form->getPhpValues();
        $values['form']['database'] = 'sqlite;rm -rf /';
        $this->client->request('POST', $form->getUri(), $values);

        self::assertResponseStatusCodeSame(422);
    }

    private function connectGitHub(): void
    {
        $this->client->request('POST', '/account/git/github/connect', ['_token' => $this->csrfToken('git-connect-github')]);
        self::assertResponseRedirects();
        $this->client->request('GET', '/account/git/github/callback', ['code' => 'code-ok', 'state' => $this->redirectQueryParameter('state')]);
        self::assertResponseRedirects('/account');
    }

    /**
     * @param array<string, string> $options
     * @param array<string, string> $repository
     */
    private function runWizard(array $options, string $mode, array $repository = []): string
    {
        $this->client->request('GET', '/wizard/symfony-twig?reset=1');
        $this->client->followRedirect();
        $this->client->submitForm('Continuer', ['form[name]' => 'mon-projet', 'form[vendor]' => 'acme', 'form[description]' => 'Projet de démonstration']);
        self::assertResponseRedirects();
        $this->client->followRedirect();

        $values = [];
        foreach ($options as $key => $value) {
            $values['form['.$key.']'] = $value;
        }
        $this->client->submitForm('Continuer', $values);
        self::assertResponseRedirects();
        $this->client->followRedirect();

        $this->client->submitForm('Continuer', 'remote' === $mode ? ['form[mode]' => 'remote', 'form[provider]' => 'github'] : ['form[mode]' => 'local']);
        self::assertResponseRedirects();
        $this->client->followRedirect();

        if ('remote' === $mode) {
            $values = [];
            foreach ($repository as $key => $value) {
                $values['form['.$key.']'] = $value;
            }
            $this->client->submitForm('Continuer', $values);
            self::assertResponseRedirects();
            $this->client->followRedirect();
        }

        self::assertRouteSame('generation_wizard_recap');
        $this->client->submitForm('Générer le projet');
        self::assertResponseRedirects();
        $location = (string) $this->client->getResponse()->headers->get('Location');
        self::assertMatchesRegularExpression('#/generations/([0-9a-f-]{36})$#', $location);

        return substr($location, -36);
    }
}
