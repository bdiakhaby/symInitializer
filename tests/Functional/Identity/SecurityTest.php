<?php

declare(strict_types=1);

namespace App\Tests\Functional\Identity;

use App\Tests\Support\ApplicationTestCase;

/** UC-01 : inscription, connexion, contrôle d'accès, administration des comptes. */
final class SecurityTest extends ApplicationTestCase
{
    public function testRegistrationThenLogin(): void
    {
        $this->client->request('GET', '/register');
        $this->client->submitForm('Créer mon compte', [
            'registration[email]' => 'alice@example.com',
            'registration[password][first]' => self::PASSWORD,
            'registration[password][second]' => self::PASSWORD,
        ]);
        self::assertResponseRedirects('/login');

        $this->client->followRedirect();
        $this->client->submitForm('Se connecter', ['_username' => 'alice@example.com', '_password' => self::PASSWORD]);
        $this->client->followRedirect();
        self::assertRouteSame('generation_dashboard');
    }

    public function testWeakPasswordIsRefused(): void
    {
        $this->client->request('GET', '/register');
        $this->client->submitForm('Créer mon compte', [
            'registration[email]' => 'bob@example.com',
            'registration[password][first]' => 'court',
            'registration[password][second]' => 'court',
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testDuplicateEmailIsRefused(): void
    {
        $this->createUser('carol@example.com');
        $this->client->request('GET', '/register');
        $this->client->submitForm('Créer mon compte', [
            'registration[email]' => 'carol@example.com',
            'registration[password][first]' => self::PASSWORD,
            'registration[password][second]' => self::PASSWORD,
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testWrongPasswordIsRejected(): void
    {
        $this->createUser('dave@example.com');
        $this->client->request('GET', '/login');
        $this->client->submitForm('Se connecter', ['_username' => 'dave@example.com', '_password' => 'mauvais-mot-de-passe']);
        $this->client->followRedirect();

        self::assertRouteSame('identity_login');
        self::assertSelectorExists('.flash-error, .alert, [role=alert]');
    }

    public function testProtectedPagesRequireAuthentication(): void
    {
        foreach (['/dashboard', '/generations', '/account', '/wizard/symfony-twig/project'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseRedirects('/login', null, $url);
        }
    }

    public function testAdministrationIsReservedToAdmins(): void
    {
        $this->loginAs($this->createUser('user@example.com'));
        $this->client->request('GET', '/admin/users');
        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminCanDisableAnAccountWhichThenCannotLogIn(): void
    {
        $target = $this->createUser('eve@example.com');
        $this->loginAs($this->createUser('admin@example.com', admin: true));
        $this->client->request('GET', '/admin/users');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'eve@example.com');

        $this->client->request('POST', '/admin/users/'.$target->id().'/enabled', ['_token' => $this->csrfToken('user-enabled-'.$target->id()), 'enabled' => '0']);
        self::assertResponseRedirects();

        $this->client->getCookieJar()->clear();
        $this->client->request('GET', '/login');
        $this->client->submitForm('Se connecter', ['_username' => 'eve@example.com', '_password' => self::PASSWORD]);
        $this->client->followRedirect();
        self::assertRouteSame('identity_login');
    }
}
