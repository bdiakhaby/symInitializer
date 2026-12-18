<?php

declare(strict_types=1);

namespace App\GitProvider\Application\Query;

use App\GitProvider\Application\Service\AccessTokenProvider;
use App\GitProvider\Application\Service\GitProviderRegistry;
use App\GitProvider\Domain\Model\NamespaceRef;
use App\GitProvider\Domain\Model\RepositoryRef;
use App\GitProvider\Domain\Port\GitConnectionRepository;

final readonly class GitAccountQueries
{
    public function __construct(
        private GitProviderRegistry $registry,
        private GitConnectionRepository $connections,
        private AccessTokenProvider $tokens,
    ) {
    }

    /**
     * @return list<ConnectionView> une ligne par fournisseur disponible
     */
    public function connections(string $userId): array
    {
        $views = [];
        foreach ($this->registry->all() as $id => $provider) {
            $connection = $this->connections->forUserAndProvider($userId, $id);
            $views[] = new ConnectionView(
                $id,
                $provider->label(),
                $provider->isConfigured(),
                $connection?->id(),
                $connection?->accountLogin(),
                $connection?->scopes(),
                $connection?->connectedAt(),
                $connection?->expiresAt(),
            );
        }

        return $views;
    }

    /**
     * @return list<NamespaceRef>
     */
    public function namespaces(string $userId, string $provider): array
    {
        return $this->registry->hosting($provider)->listNamespaces($this->tokens->for($userId, $provider));
    }

    /**
     * @return list<RepositoryRef>
     */
    public function repositories(string $userId, string $provider, string $namespace): array
    {
        return $this->registry->hosting($provider)->listRepositories($this->tokens->for($userId, $provider), $namespace);
    }

    public function inspect(string $userId, string $provider, string $namespace, string $name): ?RepositoryRef
    {
        return $this->registry->hosting($provider)->findRepository($this->tokens->for($userId, $provider), $namespace, $name);
    }
}
