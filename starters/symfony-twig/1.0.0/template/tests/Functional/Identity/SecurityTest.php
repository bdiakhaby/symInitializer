<?php

declare(strict_types=1);

namespace App\Tests\Functional\Identity;

use App\Tests\Functional\WebTestCaseWithUser;

/**
 * Tests de sécurité : authentification par formulaire, CSRF, déconnexion.
 */
final class SecurityTest extends WebTestCaseWithUser
{
    public function testHomeAndLoginArePublic(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        $client->request('GET', '/login');
        self::assertResponseIsSuccessful();
    }

    public function testLoginWithValidCredentials(): void
    {
        $client = static::createClient();
        $this->createUser($client, 'alice@example.com', 'correct-horse-battery');

        $client->request('GET', '/login');
        $client->submitForm('Se connecter', ['_username' => 'alice@example.com', '_password' => 'correct-horse-battery']);

        self::assertResponseRedirects('/');
        $client->followRedirect();
        self::assertSelectorTextContains('.welcome', 'alice@example.com');
    }

    public function testLoginWithAWrongPasswordFails(): void
    {
        $client = static::createClient();
        $this->createUser($client, 'bob@example.com', 'correct-horse-battery');

        $client->request('GET', '/login');
        $client->submitForm('Se connecter', ['_username' => 'bob@example.com', '_password' => 'wrong-password']);
        $client->followRedirect();

        self::assertSelectorExists('.flash-error');
    }

    public function testLoginIsRejectedWithoutAValidCsrfToken(): void
    {
        $client = static::createClient();
        $this->createUser($client, 'carol@example.com', 'correct-horse-battery');

        $client->request('POST', '/login', ['_username' => 'carol@example.com', '_password' => 'correct-horse-battery', '_csrf_token' => 'forged']);
        $client->followRedirect();

        self::assertSelectorExists('.flash-error');
        $client->request('GET', '/');
        self::assertSelectorNotExists('.welcome');
    }
}
