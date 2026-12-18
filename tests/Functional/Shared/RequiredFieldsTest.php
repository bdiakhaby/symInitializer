<?php

declare(strict_types=1);

namespace App\Tests\Functional\Shared;

use App\Tests\Support\ApplicationTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Champs obligatoires laissés vides : réponse 422 (Turbo réaffiche le formulaire), message en français sous
 * chaque champ, champ marqué invalide et relié à son message. Les formulaires sont en « novalidate » : c'est
 * cet affichage (et le contrôleur form-validation côté navigateur) qui informe, pas l'infobulle native.
 */
final class RequiredFieldsTest extends ApplicationTestCase
{
    public function testEmptyProjectStepShowsAnErrorUnderEachRequiredField(): void
    {
        $this->loginAs($this->createUser('vide@example.com'));
        $crawler = $this->projectStep();
        self::assertNotNull($crawler->filter('form')->attr('novalidate'));
        self::assertSame('form-validation', $crawler->filter('body')->attr('data-controller'));

        $crawler = $this->client->submitForm('Continuer', ['form[name]' => '', 'form[vendor]' => '']);

        self::assertResponseStatusCodeSame(422);
        $this->assertFieldError($crawler, 'form_name', 'Le nom du projet est obligatoire.');
        $this->assertFieldError($crawler, 'form_vendor', 'Le namespace / vendor est obligatoire.');
    }

    public function testRecommendedSettingsWithAnEmptyNameAreRefusedWithAMessage(): void
    {
        $this->loginAs($this->createUser('rapide@example.com'));
        $this->projectStep();

        $crawler = $this->client->submitForm('Réglages recommandés', ['form[name]' => '', 'form[vendor]' => 'acme']);

        self::assertResponseStatusCodeSame(422);
        $this->assertFieldError($crawler, 'form_name', 'Le nom du projet est obligatoire.');
        self::assertCount(0, $crawler->filter('#form_vendor[aria-invalid]'), 'Champ renseigné : pas d\'erreur.');
    }

    public function testEmptyRegistrationShowsAnErrorUnderEachRequiredField(): void
    {
        $this->client->request('GET', '/register');
        $crawler = $this->client->submitForm('Créer mon compte', [
            'registration[email]' => '',
            'registration[password][first]' => '',
            'registration[password][second]' => '',
        ]);

        self::assertResponseStatusCodeSame(422);
        $this->assertFieldError($crawler, 'registration_email', 'L\'adresse e-mail est obligatoire.');
        self::assertSelectorTextContains('main', 'Le mot de passe est obligatoire.');
    }

    public function testEmptyLoginShowsAMessageInFrench(): void
    {
        $crawler = $this->client->request('GET', '/login');
        self::assertNotNull($crawler->filter('main form')->attr('novalidate'));
        self::assertCount(2, $crawler->filter('main form label.required'));

        $this->client->submitForm('Se connecter', ['_username' => '', '_password' => '']);
        $this->client->followRedirect();

        self::assertSelectorTextContains('main', 'Identifiants invalides');
    }

    private function projectStep(): Crawler
    {
        $this->client->request('GET', '/wizard/symfony-twig?reset=1');

        return $this->client->followRedirect();
    }

    private function assertFieldError(Crawler $crawler, string $id, string $message): void
    {
        $field = $crawler->filter('#'.$id);
        self::assertSame('true', $field->attr('aria-invalid'), $id.' marqué invalide.');
        self::assertStringContainsString($id.'_errors', (string) $field->attr('aria-describedby'), $id.' relié à son message.');
        self::assertStringContainsString($message, $crawler->filter('#'.$id.'_errors')->text());
    }
}
