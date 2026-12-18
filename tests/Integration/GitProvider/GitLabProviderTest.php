<?php

declare(strict_types=1);

namespace App\Tests\Integration\GitProvider;

use App\GitProvider\Domain\Model\RepositoryRef;
use App\GitProvider\Infrastructure\Provider\GitLabProvider;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Tests de contrat de l'adaptateur GitLab (gitlab.com ou auto-hébergé), sans appel réel.
 */
final class GitLabProviderTest extends TestCase
{
    public function testSelfHostedInstanceIsSupported(): void
    {
        $url = $this->provider(new MockHttpClient(), 'https://gitlab.example.org')->authorizationUrl('s', 'c', 'https://app.test/cb');
        parse_str((string) parse_url($url, \PHP_URL_QUERY), $query);

        self::assertStringStartsWith('https://gitlab.example.org/oauth/authorize?', $url);
        self::assertSame('code', $query['response_type']);
        self::assertSame('S256', $query['code_challenge_method']);
        self::assertSame('api read_user', $query['scope']);
    }

    public function testInsecureBaseUrlIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->provider(new MockHttpClient(), 'http://gitlab.example.org');
    }

    public function testNamespacesIncludeNestedGroups(): void
    {
        $http = new MockHttpClient(new JsonMockResponse([
            ['id' => 1, 'full_path' => 'jdoe', 'kind' => 'user'],
            ['id' => 2, 'full_path' => 'acme/backend', 'kind' => 'group'],
        ]));

        $namespaces = $this->provider($http)->listNamespaces('token');

        self::assertSame(['jdoe', 'acme/backend'], array_map(static fn ($n): string => $n->path, $namespaces));
        self::assertSame('jdoe (compte personnel)', $namespaces[0]->label);
    }

    public function testCreatesProjectInGroupWithoutReadme(): void
    {
        $requests = [];
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use (&$requests): MockResponse {
            $requests[] = $method.' '.$url;
            if ('GET' === $method) {
                return new JsonMockResponse(['id' => 7, 'full_path' => 'acme/backend']);
            }
            self::assertIsString($options['body']);
            $body = json_decode($options['body'], true);
            self::assertIsArray($body);
            self::assertSame(7, $body['namespace_id']);
            self::assertFalse($body['initialize_with_readme']);
            self::assertSame('private', $body['visibility']);

            return new JsonMockResponse([
                'id' => 99, 'path' => 'demo', 'namespace' => ['full_path' => 'acme/backend'],
                'web_url' => 'https://gitlab.com/acme/backend/demo', 'http_url_to_repo' => 'https://gitlab.com/acme/backend/demo.git',
                'visibility' => 'private', 'permissions' => ['project_access' => ['access_level' => 50]],
            ], ['http_code' => 201]);
        });

        $repository = $this->provider($http)->createRepository('token', 'acme/backend', 'demo', 'Démo', true);

        self::assertSame(['GET https://gitlab.com/api/v4/namespaces/acme%2Fbackend', 'POST https://gitlab.com/api/v4/projects'], $requests);
        self::assertSame('acme/backend', $repository->namespace);
        self::assertTrue($repository->canPush);
    }

    public function testPushRuleUnavailableOnFreePlanIsReported(): void
    {
        $http = new MockHttpClient(static function (string $method, string $url): MockResponse {
            if (str_ends_with($url, '/push_rule')) {
                return new JsonMockResponse(['message' => '404 Not Found'], ['http_code' => 404]);
            }
            if ('DELETE' === $method) {
                return new MockResponse('', ['http_code' => 404]);
            }

            return new JsonMockResponse([], ['http_code' => 'POST' === $method ? 201 : 200]);
        });

        $report = $this->provider($http)->protect('token', new RepositoryRef('acme', 'demo', 'https://gitlab.com/acme/demo', 'https://gitlab.com/acme/demo.git', true, true));

        self::assertCount(4, $report);
        self::assertStringContainsString('Protection de master appliquée', $report[1]);
        self::assertStringContainsString('Protection de develop appliquée', $report[2]);
        self::assertStringContainsString('Push rule serveur non appliquée', $report[3]);
    }

    private function provider(MockHttpClient $http, string $baseUrl = 'https://gitlab.com'): GitLabProvider
    {
        return new GitLabProvider($http, new MockClock('2026-01-01 00:00:00'), $baseUrl, 'client-id', 'client-secret');
    }
}
