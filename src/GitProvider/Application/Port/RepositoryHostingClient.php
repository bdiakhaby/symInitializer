<?php

declare(strict_types=1);

namespace App\GitProvider\Application\Port;

use App\GitProvider\Domain\Model\NamespaceRef;
use App\GitProvider\Domain\Model\RepositoryRef;

/**
 * Opérations d'hébergement de dépôts (ADR-0005). Toutes reçoivent un jeton déjà déchiffré.
 */
interface RepositoryHostingClient
{
    public function id(): string;

    /**
     * Identifiant à présenter à git avec le jeton comme mot de passe.
     */
    public function gitUsername(): string;

    /**
     * @return list<NamespaceRef>
     */
    public function listNamespaces(string $accessToken): array;

    /**
     * @return list<RepositoryRef>
     */
    public function listRepositories(string $accessToken, string $namespace): array;

    public function findRepository(string $accessToken, string $namespace, string $name): ?RepositoryRef;

    public function createRepository(string $accessToken, string $namespace, string $name, string $description, bool $private): RepositoryRef;

    /**
     * Branche par défaut, protections de master/develop, restriction de création des autres branches.
     *
     * @return list<string> compte rendu de ce qui a été appliqué ou non (selon plan et permissions)
     */
    public function protect(string $accessToken, RepositoryRef $repository): array;
}
