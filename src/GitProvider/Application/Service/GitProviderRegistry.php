<?php

declare(strict_types=1);

namespace App\GitProvider\Application\Service;

use App\GitProvider\Application\Port\OAuthProvider;
use App\GitProvider\Application\Port\RepositoryHostingClient;
use App\GitProvider\Domain\Exception\GitProviderException;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Résout les adaptateurs par identifiant de fournisseur : ajouter un fournisseur
 * revient à enregistrer un nouveau service, sans modifier ce code (cahier des charges §11).
 */
final class GitProviderRegistry
{
    /** @var array<string, OAuthProvider> */
    private array $oauth = [];

    /** @var array<string, RepositoryHostingClient> */
    private array $hosting = [];

    /**
     * @param iterable<OAuthProvider>           $oauthProviders
     * @param iterable<RepositoryHostingClient> $hostingClients
     */
    public function __construct(
        #[AutowireIterator('symi.oauth_provider')] iterable $oauthProviders,
        #[AutowireIterator('symi.repository_hosting')] iterable $hostingClients,
    ) {
        foreach ($oauthProviders as $provider) {
            $this->oauth[$provider->id()] = $provider;
        }
        foreach ($hostingClients as $client) {
            $this->hosting[$client->id()] = $client;
        }
        ksort($this->oauth);
    }

    public function oauth(string $provider): OAuthProvider
    {
        return $this->oauth[$provider] ?? throw GitProviderException::unknown($provider);
    }

    public function hosting(string $provider): RepositoryHostingClient
    {
        return $this->hosting[$provider] ?? throw GitProviderException::unknown($provider);
    }

    /**
     * @return array<string, OAuthProvider>
     */
    public function all(): array
    {
        return $this->oauth;
    }
}
