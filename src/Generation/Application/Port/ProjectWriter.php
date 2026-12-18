<?php

declare(strict_types=1);

namespace App\Generation\Application\Port;

use App\Generation\Domain\Model\FileTree;

interface ProjectWriter
{
    /**
     * Écrit l'arborescence dans un répertoire qui ne doit pas exister.
     */
    public function write(FileTree $tree, string $directory): void;
}
