<?php

declare(strict_types=1);

namespace App\Generation\Application\Port;

use App\Generation\Domain\Model\FileTree;

interface TemplateSource
{
    /**
     * Charge les fichiers d'un template (liens symboliques refusés, limites appliquées).
     */
    public function load(string $location, int $maxFiles, int $maxBytes): FileTree;
}
