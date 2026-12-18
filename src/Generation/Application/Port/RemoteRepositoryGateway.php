<?php

declare(strict_types=1);

namespace App\Generation\Application\Port;

use App\Generation\Domain\Model\RemoteTarget;

/**
 * Accès au fournisseur Git pour le moteur, sans le connaître (ADR-0005).
 */
interface RemoteRepositoryGateway
{
    /**
     * Crée le dépôt ou vérifie qu'un dépôt existant est utilisable :
     * permission d'écriture, et ni master ni develop déjà présentes (aucun écrasement).
     *
     * @throws \App\Generation\Domain\Exception\RemoteOperationFailed
     */
    public function prepare(string $ownerId, RemoteTarget $target, string $repositoryName, string $description): PreparedRemote;

    /**
     * Applique les protections permises (branche par défaut, protections, règles de création).
     *
     * @return list<string> compte rendu lisible de ce qui a été appliqué ou non
     */
    public function protect(string $ownerId, RemoteTarget $target, string $repositoryName): array;
}
