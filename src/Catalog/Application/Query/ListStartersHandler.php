<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query;

use App\Catalog\Domain\Port\StarterCatalog;

final readonly class ListStartersHandler
{
    public function __construct(private StarterCatalog $catalog)
    {
    }

    /**
     * @return list<StarterCardView>
     */
    public function __invoke(): array
    {
        return array_map(StarterCardView::from(...), $this->catalog->all());
    }
}
