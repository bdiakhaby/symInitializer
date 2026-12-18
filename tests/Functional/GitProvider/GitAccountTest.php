<?php

declare(strict_types=1);

namespace App\Tests\Functional\GitProvider;

use App\GitProvider\Domain\Port\GitConnectionRepository;
use App\Tests\Support\ApplicationTestCase;
use App\Tests\Support\FakeGitHubApi;
use Doctrine\DBAL\Connection;

/** UC-05 / UC-06 : connexion OAuth (PKCE), jetons chiffrés, révocation. */
final class GitAccountTest extends ApplicationTestCase
{
    public function testConnectRedirectsToTheProviderWithStateAndPkce(): void
    {
        $this->loginAs($this->createUser('alice@example.com'));
        $this->client->request('POST', '/account/git/github/connect', ['_token' => $this->csrfToken('git-connect-github')]);

        $location = (string) $this->client->getResponse()->headers->get('Location');
        self::assertStringStartsWith('https://github.com/login/oauth/authorize?', $location);
        parse_str((string) parse_url($location, \PHP_URL_QUERY), $query);
        self::assertSame('test-github-client', $query['client_id']);
        self::assertSame('S256', $query['code_challenge_method']);
        self::assertGreaterThanOrEqual(32, \strlen($this->redirectQueryParameter('state')));
    }

    public function testConnectWithoutCsrfTokenIsRefused(): void
    {
        $this->loginAs($this->createUser('bob@example.com'));
        $this->client->request('POST', '/account/git/github/connect');

        self::assertResponseStatusCodeSame(403);
    }

    public function testCallbackWithForgedStateCreatesNothing(): void
    {
        $user = $this->createUser('carol@example.com');
        $this->loginAs($user);
        $this->client->request('POST', '/account/git/github/connect', ['_token' => $this->csrfToken('git-connect-github')]);
        $this->client->request('GET', '/account/git/github/callback', ['code' => 'x', 'state' => 'forge']);

        self::assertResponseRedirects('/account');
        self::assertNull(static::getContainer()->get(GitConnectionRepository::class)->forUserAndProvider($user->id(), 'github'));
        self::assertNotContains('POST https://github.com/login/oauth/access_token', FakeGitHubApi::$requests);
    }

    public function testSuccessfulConnectionStoresAnEncryptedTokenThenRevokes(): void
    {
        $user = $this->createUser('dave@example.com');
        $this->loginAs($user);
        $this->client->request('POST', '/account/git/github/connect', ['_token' => $this->csrfToken('git-connect-github')]);
        $this->client->request('GET', '/account/git/github/callback', ['code' => 'ok', 'state' => $this->redirectQueryParameter('state')]);
        $this->client->followRedirect();

        self::assertSelectorTextContains('main', FakeGitHubApi::LOGIN);
        $connection = static::getContainer()->get(GitConnectionRepository::class)->forUserAndProvider($user->id(), 'github');
        self::assertNotNull($connection);

        $raw = static::getContainer()->get(Connection::class)->fetchOne('SELECT encrypted_access_token FROM git_connection WHERE id = ?', [$connection->id()]);
        self::assertIsString($raw);
        self::assertStringNotContainsString('gho_', $raw, 'Le jeton est chiffré au repos (AC-09).');

        $this->client->request('POST', '/account/git/connections/'.$connection->id().'/revoke', ['_token' => $this->csrfToken('git-revoke-'.$connection->id())]);
        self::assertResponseRedirects('/account');
        self::assertNull(static::getContainer()->get(GitConnectionRepository::class)->forUserAndProvider($user->id(), 'github'));
    }
}
