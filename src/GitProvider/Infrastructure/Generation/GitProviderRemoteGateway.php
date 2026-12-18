<?php

declare(strict_types=1);

namespace App\GitProvider\Infrastructure\Generation;

use App\Generation\Application\Port\GitCredentials;
use App\Generation\Application\Port\PreparedRemote;
use App\Generation\Application\Port\RemoteRepositoryGateway;
use App\Generation\Domain\Exception\RemoteOperationFailed;
use App\Generation\Domain\Model\BranchPublicationPolicy;
use App\Generation\Domain\Model\RemoteTarget;
use App\GitProvider\Application\Service\AccessTokenProvider;
use App\GitProvider\Application\Service\GitProviderRegistry;
use App\GitProvider\Domain\Exception\GitProviderException;

/**
 * Adaptateur du port RemoteRepositoryGateway du moteur vers le module GitProvider.
 * Vérifie les permissions avant toute publication (cahier des charges §6.4) et refuse tout écrasement (cahier des charges §7.2).
 */
final readonly class GitProviderRemoteGateway implements RemoteRepositoryGateway
{
    public function __construct(private GitProviderRegistry $registry, private AccessTokenProvider $tokens)
    {
    }

    public function prepare(string $ownerId, RemoteTarget $target, string $repositoryName, string $description): PreparedRemote
    {
        try {
            $client = $this->registry->hosting($target->provider);
            $token = $this->tokens->for($ownerId, $target->provider);
            $existing = $client->findRepository($token, $target->namespace, $repositoryName);

            if ($target->createRepository) {
                if (null !== $existing) {
                    throw new RemoteOperationFailed(\sprintf('Le dépôt %s/%s existe déjà : choisissez « dépôt existant » ou un autre nom.', $target->namespace, $repositoryName));
                }
                $repository = $client->createRepository($token, $target->namespace, $repositoryName, $description, $target->private);
                $created = true;
            } else {
                if (null === $existing) {
                    throw new RemoteOperationFailed(\sprintf('Le dépôt %s/%s est introuvable ou inaccessible.', $target->namespace, $repositoryName));
                }
                $repository = $existing;
                $created = false;
            }
            if (!$repository->canPush) {
                throw new RemoteOperationFailed(\sprintf('Permission d\'écriture absente sur %s.', $repository->fullPath()));
            }
            $conflicts = array_intersect($repository->branches, BranchPublicationPolicy::PUBLISHABLE_BRANCHES);
            if ([] !== $conflicts) {
                throw new RemoteOperationFailed(\sprintf('Le dépôt %s contient déjà %s : publication refusée pour ne rien écraser.', $repository->fullPath(), implode(' et ', $conflicts)));
            }

            return new PreparedRemote($repository->cloneUrl, $repository->webUrl, new GitCredentials($client->gitUsername(), $token), $created);
        } catch (GitProviderException $e) {
            throw new RemoteOperationFailed($e->getMessage(), 0, $e);
        }
    }

    public function protect(string $ownerId, RemoteTarget $target, string $repositoryName): array
    {
        try {
            $client = $this->registry->hosting($target->provider);
            $token = $this->tokens->for($ownerId, $target->provider);
            $repository = $client->findRepository($token, $target->namespace, $repositoryName)
                ?? throw new RemoteOperationFailed('Dépôt introuvable après publication.');

            return $client->protect($token, $repository);
        } catch (GitProviderException $e) {
            return ['Protections non appliquées : '.$e->getMessage()];
        }
    }
}
