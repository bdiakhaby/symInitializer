<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Simulation de l'API GitHub pour les tests fonctionnels et d'acceptation (aucun appel réseau).
 * Les dépôts « créés » pointent vers des dépôts nus locaux (file://) : le push est réel,
 * seule l'API d'hébergement est simulée.
 */
final class FakeGitHubApi
{
    public const string LOGIN = 'jdoe';
    public const string ORGANIZATION = 'acme';

    /** Répertoire où sont créés les dépôts nus simulés. */
    public static ?string $remotesDirectory = null;

    /** @var array<string, array<string, mixed>> dépôts existants, indexés par « owner/name » */
    public static array $repositories = [];

    /** @var array<string, list<string>> branches existantes, indexées par « owner/name » */
    public static array $branches = [];

    /** @var list<string> */
    public static array $requests = [];

    public static function reset(?string $remotesDirectory = null): void
    {
        self::$remotesDirectory = $remotesDirectory;
        self::$repositories = [];
        self::$branches = [];
        self::$requests = [];
    }

    /**
     * @param array<string, mixed> $options
     */
    public function __invoke(string $method, string $url, array $options): MockResponse
    {
        self::$requests[] = $method.' '.$url;
        $path = (string) parse_url($url, \PHP_URL_PATH);
        $host = (string) parse_url($url, \PHP_URL_HOST);

        if ('github.com' === $host && '/login/oauth/access_token' === $path) {
            return new JsonMockResponse(['access_token' => 'gho_'.str_repeat('t', 36), 'scope' => 'repo,read:org', 'token_type' => 'bearer']);
        }
        if ('api.github.com' !== $host) {
            return new MockResponse('', ['http_code' => 404]);
        }

        return match (true) {
            'GET' === $method && '/user' === $path => new JsonMockResponse(['id' => 1001, 'login' => self::LOGIN]),
            'GET' === $method && '/user/orgs' === $path => new JsonMockResponse([['login' => self::ORGANIZATION]]),
            'GET' === $method && (bool) preg_match('#^/orgs/[^/]+/repos$|^/user/repos$#', $path) => new JsonMockResponse(array_values(self::$repositories)),
            'GET' === $method && (bool) preg_match('#^/repos/([^/]+)/([^/]+)/branches$#', $path, $m) => new JsonMockResponse(array_map(
                static fn (string $b): array => ['name' => $b],
                self::$branches[$m[1].'/'.$m[2]] ?? [],
            )),
            'GET' === $method && (bool) preg_match('#^/repos/([^/]+)/([^/]+)$#', $path, $m) => isset(self::$repositories[$m[1].'/'.$m[2]])
                ? new JsonMockResponse(self::$repositories[$m[1].'/'.$m[2]])
                : new JsonMockResponse(['message' => 'Not Found'], ['http_code' => 404]),
            'POST' === $method && (bool) preg_match('#^/orgs/([^/]+)/repos$#', $path, $m) => $this->create($m[1], $options),
            'POST' === $method && '/user/repos' === $path => $this->create(self::LOGIN, $options),
            'DELETE' === $method && str_starts_with($path, '/applications/') => new MockResponse('', ['http_code' => 204]),
            \in_array($method, ['PATCH', 'PUT', 'POST'], true) => new JsonMockResponse([], ['http_code' => 'POST' === $method ? 201 : 200]),
            default => new JsonMockResponse(['message' => 'Not Found'], ['http_code' => 404]),
        };
    }

    /**
     * @param array<string, mixed> $options
     */
    private function create(string $owner, array $options): MockResponse
    {
        $body = json_decode((string) ($options['body'] ?? '{}'), true);
        \assert(\is_array($body));
        $name = (string) $body['name'];
        $remote = rtrim((string) self::$remotesDirectory, '/').'/'.$owner.'-'.$name.'.git';
        (new \Symfony\Component\Process\Process(['git', 'init', '--bare', '--quiet', '--initial-branch=master', $remote]))->mustRun();

        self::$repositories[$owner.'/'.$name] = [
            'id' => \count(self::$repositories) + 1,
            'name' => $name,
            'owner' => ['login' => $owner],
            'html_url' => 'https://github.com/'.$owner.'/'.$name,
            'clone_url' => 'file://'.$remote,
            'private' => (bool) ($body['private'] ?? true),
            'permissions' => ['push' => true],
        ];

        return new JsonMockResponse(self::$repositories[$owner.'/'.$name], ['http_code' => 201]);
    }
}
