<?php

declare(strict_types=1);

namespace App\Generation\Application\Port;

interface ArchiveBuilder
{
    /**
     * Crée une archive ZIP du répertoire (dossier .git compris, permissions conservées).
     */
    public function zip(string $sourceDirectory, string $archivePath, string $rootName): void;
}
