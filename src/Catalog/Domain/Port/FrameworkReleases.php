<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Port;

use App\Catalog\Domain\Model\FrameworkRelease;

/**
 * Versions majeures encore maintenues d'un framework frontend, de la plus récente à la plus ancienne.
 * Liste vide si le framework est inconnu.
 */
interface FrameworkReleases
{
    /**
     * @return list<FrameworkRelease>
     */
    public function supported(string $framework): array;
}
