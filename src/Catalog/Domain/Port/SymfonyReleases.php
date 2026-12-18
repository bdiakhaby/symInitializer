<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Port;

use App\Catalog\Domain\Model\SymfonyRelease;

/**
 * Branches de Symfony stables et maintenues, de la plus récente à la plus ancienne.
 */
interface SymfonyReleases
{
    /**
     * @return list<SymfonyRelease>
     */
    public function supported(): array;
}
