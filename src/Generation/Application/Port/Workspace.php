<?php

declare(strict_types=1);

namespace App\Generation\Application\Port;

interface Workspace
{
    /**
     * Répertoire de travail isolé et vide pour une génération (recréé à chaque tentative).
     */
    public function prepare(string $generationId): string;

    public function archivePath(string $generationId, string $projectName): string;

    public function remove(string $generationId): void;
}
