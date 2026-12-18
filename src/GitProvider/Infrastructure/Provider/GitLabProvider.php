<?php

declare(strict_types=1);

namespace App\GitProvider\Infrastructure\Provider;

use App\GitProvider\Application\Port\OAuthProvider;
use App\GitProvider\Application\Port\RepositoryHostingClient;
use App\GitProvider\Domain\Exception\GitProviderException;
use App\GitProvider\Domain\Model\NamespaceRef;
use App\GitProvider\Domain\Model\OAuthTokens;
use App\GitProvider\Domain\Model\RemoteAccount;
use App\GitProvider\Domain\Model\RepositoryRef;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;
use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Adaptateur GitLab (gitlab.com ou instance auto-hébergée via GITLAB_URL).
 * Scopes : « api » (création de projet, protections) et « read_user ». Jetons expirants + refresh.
 */
final class GitLabProvider extends HttpProviderClient implements OAuthProvider, RepositoryHostingClient
{
    private const int DEVELOPER = 30;
    private const int MAINTAINER = 40;

    private readonly string $baseUrl;

    public function __construct(
        HttpClientInterface $http,
        private readonly ClockInterface $clock,
        #[Autowire('%env(GITLAB_URL)%')] string $baseUrl,
        #[Autowire('%env(GITLAB_CLIENT_ID)%')] private readonly string $clientId,
        #[Autowire('%env(GITLAB_CLIENT_SECRET)%')] #[SensitiveParameter] private readonly string $clientSecret,
    ) {
        parent::__construct($http);
        if (!preg_match('#^https://[A-Za-z0-9.-]+(:\d+)?(/[A-Za-z0-9._-]+)*$#', rtrim($baseUrl, '/'))) {
            throw new InvalidArgumentException('GITLAB_URL doit être une URL https.');
        }
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public function id(): string
    {
        return 'gitlab';
    }

    public function label(): string
    {
        return 'GitLab';
    }

    public function isConfigured(): bool
    {
        return '' !== $this->clientId && '' !== $this->clientSecret;
    }

    public function scopes(): array
    {
        return ['api', 'read_user'];
    }

    public function gitUsername(): string
    {
        return 'oauth2';
    }

    public function authorizationUrl(string $state, string $codeChallenge, string $redirectUri): string
    {
        return $this->baseUrl.'/oauth/authorize?'.http_build_query([
            'client_id' => $this->clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => implode(' ', $this->scopes()),
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);
    }

    public function exchangeCode(string $code, string $codeVerifier, string $redirectUri): OAuthTokens
    {
        return $this->tokensFrom($this->json('POST', $this->baseUrl.'/oauth/token', ['body' => [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $redirectUri,
            'code_verifier' => $codeVerifier,
        ]]), $this->clock->now());
    }

    public function refresh(string $refreshToken): OAuthTokens
    {
        return $this->tokensFrom($this->json('POST', $this->baseUrl.'/oauth/token', ['body' => [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'refresh_token' => $refreshToken,
            'grant_type' => 'refresh_token',
        ]]), $this->clock->now());
    }

    public function revoke(string $accessToken): bool
    {
        $response = $this->send('POST', $this->baseUrl.'/oauth/revoke', ['body' => [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'token' => $accessToken,
        ]]);

        return 200 === $response->getStatusCode();
    }

    public function fetchAccount(string $accessToken): RemoteAccount
    {
        $user = $this->api('GET', '/user', $accessToken);

        return new RemoteAccount((string) $user['id'], (string) $user['username']);
    }

    public function listNamespaces(string $accessToken): array
    {
        $namespaces = [];
        foreach ($this->api('GET', '/namespaces?per_page=100', $accessToken) as $namespace) {
            $isUser = 'user' === ($namespace['kind'] ?? '');
            $namespaces[] = new NamespaceRef(
                (string) $namespace['full_path'],
                (string) $namespace['full_path'].($isUser ? ' (compte personnel)' : ''),
                $isUser ? NamespaceRef::USER : NamespaceRef::ORGANIZATION,
                (string) $namespace['id'],
            );
        }

        return $namespaces;
    }

    public function listRepositories(string $accessToken, string $namespace): array
    {
        $projects = $this->api('GET', '/projects?membership=true&min_access_level='.self::DEVELOPER.'&order_by=last_activity_at&per_page=100&simple=false', $accessToken);

        return array_values(array_map($this->repository(...), array_filter(
            $projects,
            static fn (array $p): bool => ($p['namespace']['full_path'] ?? null) === $namespace,
        )));
    }

    public function findRepository(string $accessToken, string $namespace, string $name): ?RepositoryRef
    {
        $response = $this->send('GET', $this->baseUrl.'/api/v4/projects/'.rawurlencode($namespace.'/'.$name), ['headers' => $this->headers($accessToken)]);
        if (404 === $response->getStatusCode()) {
            return null;
        }
        if (200 !== $response->getStatusCode()) {
            throw $this->httpError($response->getStatusCode(), $response);
        }
        $project = $response->toArray(false);
        $branches = ($project['empty_repo'] ?? false)
            ? []
            : array_values(array_map(static fn (array $b): string => (string) $b['name'], $this->api('GET', '/projects/'.(int) $project['id'].'/repository/branches?per_page=100', $accessToken)));

        return $this->repository($project, $branches);
    }

    public function createRepository(string $accessToken, string $namespace, string $name, string $description, bool $private): RepositoryRef
    {
        $ns = $this->api('GET', '/namespaces/'.rawurlencode($namespace), $accessToken);

        return $this->repository($this->api('POST', '/projects', $accessToken, [
            'name' => $name,
            'path' => $name,
            'namespace_id' => (int) $ns['id'],
            'description' => $description,
            'visibility' => $private ? 'private' : 'public',
            'initialize_with_readme' => false,
        ], [201]));
    }

    public function protect(string $accessToken, RepositoryRef $repository): array
    {
        $base = '/projects/'.rawurlencode($repository->fullPath());
        $report = [];
        try {
            $this->api('PUT', $base, $accessToken, ['default_branch' => 'master']);
            $report[] = 'Branche par défaut : master.';
        } catch (GitProviderException $e) {
            $report[] = 'Branche par défaut non modifiée ('.$e->getMessage().').';
        }
        foreach (['master' => self::MAINTAINER, 'develop' => self::DEVELOPER] as $branch => $pushLevel) {
            try {
                $this->send('DELETE', $this->baseUrl.'/api/v4'.$base.'/protected_branches/'.$branch, ['headers' => $this->headers($accessToken)]);
                $this->api('POST', $base.'/protected_branches', $accessToken, [
                    'name' => $branch,
                    'push_access_level' => $pushLevel,
                    'merge_access_level' => self::MAINTAINER,
                    'allow_force_push' => false,
                ], [201]);
                $report[] = \sprintf('Protection de %s appliquée (force-push interdit).', $branch);
            } catch (GitProviderException $e) {
                $report[] = \sprintf('Protection de %s non appliquée : %s', $branch, $e->getMessage());
            }
        }
        try {
            $this->api('POST', $base.'/push_rule', $accessToken, ['branch_name_regex' => '^(master|develop)$'], [201]);
            $report[] = 'Push rule serveur active : toute autre branche est refusée par GitLab.';
        } catch (GitProviderException $e) {
            $report[] = 'Push rule serveur non appliquée (GitLab Premium requis ou permission insuffisante) : seule la protection locale (hook pre-push) s\'applique.';
        }

        return $report;
    }

    /**
     * @param array<mixed>|null $body
     * @param list<int>         $accepted
     *
     * @return array<mixed>
     */
    private function api(string $method, string $path, string $accessToken, ?array $body = null, array $accepted = [200, 201, 204]): array
    {
        $options = ['headers' => $this->headers($accessToken)];
        if (null !== $body) {
            $options['json'] = $body;
        }

        return $this->json($method, $this->baseUrl.'/api/v4'.$path, $options, $accepted);
    }

    /**
     * @return array<string, string>
     */
    private function headers(string $accessToken): array
    {
        return ['Authorization' => 'Bearer '.$accessToken, 'User-Agent' => 'symInitializer'];
    }

    /**
     * @param array<mixed> $project
     * @param list<string> $branches
     */
    private function repository(array $project, array $branches = []): RepositoryRef
    {
        $access = max(
            (int) ($project['permissions']['project_access']['access_level'] ?? 0),
            (int) ($project['permissions']['group_access']['access_level'] ?? 0),
        );

        return new RepositoryRef(
            (string) $project['namespace']['full_path'],
            (string) $project['path'],
            (string) $project['web_url'],
            (string) $project['http_url_to_repo'],
            $access >= self::DEVELOPER,
            'public' !== ($project['visibility'] ?? 'private'),
            $branches,
            (string) $project['id'],
        );
    }
}
