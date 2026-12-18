<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Port;

use App\Catalog\Domain\Model\Starter;

interface StarterCatalog
{
    /**
     * @return list<Starter>
     */
    public function all(): array;

    public function get(string $starterId): Starter;
}
