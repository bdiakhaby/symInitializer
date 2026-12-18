<?php

declare(strict_types=1);

namespace App\Tests\Integration\GitProvider;

use App\GitProvider\Domain\Exception\GitProviderException;
use App\GitProvider\Domain\Model\RepositoryRef;
use App\GitProvider\Infrastructure\Provider\GitHubProvider;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Tests de contrat de l'adaptateur GitHub : requêtes émises et lecture des réponses,
 * sur la base de la documentation de l'API REST GitHub (aucun appel réel).
 */
final class GitHubProviderTest extends TestCase
{
    public function testAuthorizationUrlUsesPkceAndState(): void
    {
        $url = $this->provider(new MockHttpClient())->authorizationUrl('state-123', 'challenge-abc', 'https://app.test/account/github/callback');
        parse_str((string) parse_url($url, \PHP_URL_QUERY), $query);

        self::assertStringStartsWith('https://github.com/login/oauth/authorize?', $url);
        self::assertSame('client-id', $query['client_id']);
        self::assertSame('state-123', $query['state']);
        self::assertSame('challenge-abc', $query['code_challenge']);
        self::assertSame('S256', $query['code_challenge_method']);
        self::assertSame('repo read:org', $query['scope']);
    }

    public function testCodeExchangeSendsTheVerifierAndReadsTokens(): void
    {
        $sent = [];
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use (&$sent): MockResponse {
            $sent = ['method' => $method, 'url' => $url, 'body' => $options['body'] ?? ''];

            return new JsonMockResponse(['access_token' => 'gho_x', 'refresh_token' => 'ghr_y', 'expires_in' => 28800, 'scope' => 'repo,read:org']);
        });

        $tokens = $this->provider($http)->exchangeCode('code-1', 'verifier-1', 'https://app.test/cb');

        self::assertSame('POST', $sent['method']);
        self::assertSame('https://github.com/login/oauth/access_token', $sent['url']);
        self::assertIsString($sent['body']);
        self::assertStringContainsString('code_verifier=verifier-1', $sent['body']);
        self::assertSame('gho_x', $tokens->accessToken);
        self::assertSame('ghr_y', $tokens->refreshToken);
        self::assertSame('repo read:org', $tokens->scopes);
        self::assertEquals(new DateTimeImmutable('2026-01-01 08:00:00'), $tokens->expiresAt);
        self::assertStringNotContainsString('gho_x', print_r($tokens, true), 'Le jeton ne doit pas apparaître dans un dump.');
    }

    public function testOAuthErrorIsReportedWithoutToken(): void
    {
        $http = new MockHttpClient(new JsonMockResponse(['error' => 'bad_verification_code', 'error_description' => 'The code passed is incorrect or expired.']));

        $this->expectException(GitProviderException::class);
        $this->expectExceptionMessage('The code passed is incorrect or expired.');
        $this->provider($http)->exchangeCode('bad', 'v', 'https://app.test/cb');
    }

    public function testListsPersonalAccountAndOrganizations(): void
    {
        $http = new MockHttpClient([
            new JsonMockResponse(['id' => 1, 'login' => 'jdoe']),
            new JsonMockResponse([['login' => 'acme'], ['login' => 'labs']]),
        ]);

        $namespaces = $this->provider($http)->listNamespaces('token');

        self::assertSame(['jdoe', 'acme', 'labs'], array_map(static fn ($n): string => $n->path, $namespaces));
    }

    public function testCreatesRepositoryInAnOrganizationWithoutInitialCommit(): void
    {
        $requests = [];
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use (&$requests): MockResponse {
            $requests[] = $method.' '.$url;
            if (str_ends_with($url, '/user')) {
                return new JsonMockResponse(['id' => 1, 'login' => 'jdoe']);
            }
            self::assertIsString($options['body']);
            $body = json_decode($options['body'], true);
            self::assertIsArray($body);
            self::assertFalse($body['auto_init'], 'Le dépôt doit être vide pour recevoir master et develop.');
            self::assertTrue($body['private']);

            return new JsonMockResponse(self::repo('acme', 'demo'), ['http_code' => 201]);
        });

        $repository = $this->provider($http)->createRepository('token', 'acme', 'demo', 'Démo', true);

        self::assertSame(['GET https://api.github.com/user', 'POST https://api.github.com/orgs/acme/repos'], $requests);
        self::assertSame('https://github.com/acme/demo.git', $repository->cloneUrl);
        self::assertTrue($repository->canPush);
    }

    public function testFindRepositoryReturnsNullWhenAbsent(): void
    {
        $http = new MockHttpClient(new MockResponse('{"message":"Not Found"}', ['http_code' => 404]));

        self::assertNull($this->provider($http)->findRepository('token', 'acme', 'absent'));
    }

    public function testProtectReportsHonestlyWhatCouldNotBeApplied(): void
    {
        $http = new MockHttpClient(static function (string $method, string $url): MockResponse {
            if (str_ends_with($url, '/rulesets')) {
                return new JsonMockResponse(['message' => 'Upgrade to GitHub Pro or make this repository public to enable this feature.'], ['http_code' => 403]);
            }

            return new JsonMockResponse([], ['http_code' => 200]);
        });

        $report = $this->provider($http)->protect('token', new RepositoryRef('acme', 'demo', 'https://github.com/acme/demo', 'https://github.com/acme/demo.git', true, true));

        self::assertContains('Branche par défaut : master.', $report);
        self::assertCount(4, $report);
        self::assertStringContainsString('Ruleset serveur non appliqué', $report[3]);
        self::assertStringContainsString('hook pre-push', $report[3]);
    }

    public function testNetworkFailureIsExplained(): void
    {
        $http = new MockHttpClient(static fn (): MockResponse => new MockResponse('', ['error' => 'Connection refused']));

        $this->expectException(GitProviderException::class);
        $this->expectExceptionMessage('GitHub est injoignable');
        $this->provider($http)->fetchAccount('token');
    }

    public function testUnauthorizedAsksToReconnect(): void
    {
        $http = new MockHttpClient(new JsonMockResponse(['message' => 'Bad credentials'], ['http_code' => 401]));

        $this->expectException(GitProviderException::class);
        $this->expectExceptionMessage('reconnectez');
        $this->provider($http)->fetchAccount('token');
    }

    private function provider(MockHttpClient $http): GitHubProvider
    {
        return new GitHubProvider($http, new MockClock('2026-01-01 00:00:00'), 'client-id', 'client-secret');
    }

    /** @return array<string, mixed> */
    private static function repo(string $owner, string $name): array
    {
        return [
            'id' => 42,
            'name' => $name,
            'owner' => ['login' => $owner],
            'html_url' => 'https://github.com/'.$owner.'/'.$name,
            'clone_url' => 'https://github.com/'.$owner.'/'.$name.'.git',
            'private' => true,
            'permissions' => ['push' => true],
        ];
    }
}
