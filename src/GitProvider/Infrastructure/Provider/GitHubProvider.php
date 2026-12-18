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
use Psr\Clock\ClockInterface;
use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Adaptateur GitHub (application OAuth). Scopes : « repo » (création, push et protection
 * de dépôts privés ou publics) et « read:org » (lister les organisations). Voir ADR-0005.
 */
final class GitHubProvider extends HttpProviderClient implements OAuthProvider, RepositoryHostingClient
{
    private const string API = 'https://api.github.com';
    private const string WEB = 'https://github.com';
    private const array HEADERS = ['Accept' => 'application/vnd.github+json', 'X-GitHub-Api-Version' => '2022-11-28', 'User-Agent' => 'symInitializer'];

    public function __construct(
        HttpClientInterface $http,
        private readonly ClockInterface $clock,
        #[Autowire('%env(GITHUB_CLIENT_ID)%')] private readonly string $clientId,
        #[Autowire('%env(GITHUB_CLIENT_SECRET)%')] #[SensitiveParameter] private readonly string $clientSecret,
    ) {
        parent::__construct($http);
    }

    public function id(): string
    {
        return 'github';
    }

    public function label(): string
    {
        return 'GitHub';
    }

    public function isConfigured(): bool
    {
        return '' !== $this->clientId && '' !== $this->clientSecret;
    }

    public function scopes(): array
    {
        return ['repo', 'read:org'];
    }

    public function gitUsername(): string
    {
        return 'x-access-token';
    }

    public function authorizationUrl(string $state, string $codeChallenge, string $redirectUri): string
    {
        return self::WEB.'/login/oauth/authorize?'.http_build_query([
            'client_id' => $this->clientId,
            'redirect_uri' => $redirectUri,
            'scope' => implode(' ', $this->scopes()),
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'allow_signup' => 'false',
        ]);
    }

    public function exchangeCode(string $code, string $codeVerifier, string $redirectUri): OAuthTokens
    {
        return $this->tokensFrom($this->json('POST', self::WEB.'/login/oauth/access_token', [
            'headers' => ['Accept' => 'application/json'],
            'body' => [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'code' => $code,
                'redirect_uri' => $redirectUri,
                'code_verifier' => $codeVerifier,
            ],
        ]), $this->clock->now());
    }

    public function refresh(string $refreshToken): OAuthTokens
    {
        return $this->tokensFrom($this->json('POST', self::WEB.'/login/oauth/access_token', [
            'headers' => ['Accept' => 'application/json'],
            'body' => [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'grant_type' => 'refresh_token',
                'refresh_token' => $refreshToken,
            ],
        ]), $this->clock->now());
    }

    public function revoke(string $accessToken): bool
    {
        $response = $this->send('DELETE', self::API.'/applications/'.rawurlencode($this->clientId).'/grant', [
            'auth_basic' => [$this->clientId, $this->clientSecret],
            'headers' => self::HEADERS,
            'json' => ['access_token' => $accessToken],
        ]);

        return 204 === $response->getStatusCode();
    }

    public function fetchAccount(string $accessToken): RemoteAccount
    {
        $user = $this->api('GET', '/user', $accessToken);

        return new RemoteAccount((string) $user['id'], (string) $user['login']);
    }

    public function listNamespaces(string $accessToken): array
    {
        $user = $this->api('GET', '/user', $accessToken);
        $namespaces = [new NamespaceRef((string) $user['login'], (string) $user['login'].' (compte personnel)', NamespaceRef::USER)];
        foreach ($this->api('GET', '/user/orgs?per_page=100', $accessToken) as $org) {
            $namespaces[] = new NamespaceRef((string) $org['login'], (string) $org['login'], NamespaceRef::ORGANIZATION);
        }

        return $namespaces;
    }

    public function listRepositories(string $accessToken, string $namespace): array
    {
        $user = $this->api('GET', '/user', $accessToken);
        $path = $namespace === $user['login']
            ? '/user/repos?affiliation=owner&sort=updated&per_page=100'
            : '/orgs/'.rawurlencode($namespace).'/repos?sort=updated&per_page=100';

        return array_values(array_map($this->repository(...), array_filter(
            $this->api('GET', $path, $accessToken),
            static fn (array $repo): bool => (bool) ($repo['permissions']['push'] ?? false),
        )));
    }

    public function findRepository(string $accessToken, string $namespace, string $name): ?RepositoryRef
    {
        $response = $this->send('GET', self::API.'/repos/'.rawurlencode($namespace).'/'.rawurlencode($name), ['headers' => $this->headers($accessToken)]);
        if (404 === $response->getStatusCode()) {
            return null;
        }
        if (200 !== $response->getStatusCode()) {
            throw $this->httpError($response->getStatusCode(), $response);
        }
        $branches = array_values(array_map(static fn (array $b): string => (string) $b['name'], $this->api('GET', '/repos/'.rawurlencode($namespace).'/'.rawurlencode($name).'/branches?per_page=100', $accessToken)));

        return $this->repository($response->toArray(false), $branches);
    }

    public function createRepository(string $accessToken, string $namespace, string $name, string $description, bool $private): RepositoryRef
    {
        $user = $this->api('GET', '/user', $accessToken);
        $path = $namespace === $user['login'] ? '/user/repos' : '/orgs/'.rawurlencode($namespace).'/repos';

        return $this->repository($this->api('POST', $path, $accessToken, [
            'name' => $name,
            'description' => $description,
            'private' => $private,
            'auto_init' => false,
            'has_wiki' => false,
        ], [201]));
    }

    public function protect(string $accessToken, RepositoryRef $repository): array
    {
        $base = '/repos/'.rawurlencode($repository->namespace).'/'.rawurlencode($repository->name);
        $report = [];
        try {
            $this->api('PATCH', $base, $accessToken, ['default_branch' => 'master']);
            $report[] = 'Branche par défaut : master.';
        } catch (GitProviderException $e) {
            $report[] = 'Branche par défaut non modifiée ('.$e->getMessage().').';
        }
        foreach (['master', 'develop'] as $branch) {
            try {
                $this->api('PUT', $base.'/branches/'.$branch.'/protection', $accessToken, [
                    'required_status_checks' => null,
                    'enforce_admins' => false,
                    'required_pull_request_reviews' => 'master' === $branch ? ['required_approving_review_count' => 0] : null,
                    'restrictions' => null,
                    'allow_force_pushes' => false,
                    'allow_deletions' => false,
                ]);
                $report[] = \sprintf('Protection de %s appliquée (force-push et suppression interdits%s).', $branch, 'master' === $branch ? ', pull request obligatoire' : '');
            } catch (GitProviderException $e) {
                $report[] = \sprintf('Protection de %s non appliquée : %s', $branch, $e->getMessage());
            }
        }
        try {
            $this->api('POST', $base.'/rulesets', $accessToken, [
                'name' => 'symInitializer — seules develop et master sont publiables',
                'target' => 'branch',
                'enforcement' => 'active',
                'conditions' => ['ref_name' => ['include' => ['~ALL'], 'exclude' => ['refs/heads/master', 'refs/heads/develop']]],
                'rules' => [['type' => 'creation']],
            ], [200, 201]);
            $report[] = 'Ruleset serveur actif : création de toute autre branche refusée par GitHub.';
        } catch (GitProviderException $e) {
            $report[] = 'Ruleset serveur non appliqué (plan ou permission) : seule la protection locale (hook pre-push) s\'applique. '.$e->getMessage();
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

        return $this->json($method, self::API.$path, $options, $accepted);
    }

    /**
     * @return array<string, string>
     */
    private function headers(string $accessToken): array
    {
        return self::HEADERS + ['Authorization' => 'Bearer '.$accessToken];
    }

    /**
     * @param array<mixed> $repo
     * @param list<string> $branches
     */
    private function repository(array $repo, array $branches = []): RepositoryRef
    {
        return new RepositoryRef(
            (string) $repo['owner']['login'],
            (string) $repo['name'],
            (string) $repo['html_url'],
            (string) $repo['clone_url'],
            (bool) ($repo['permissions']['push'] ?? false),
            (bool) $repo['private'],
            $branches,
            (string) $repo['id'],
        );
    }
}
