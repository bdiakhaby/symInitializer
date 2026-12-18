<?php

declare(strict_types=1);

namespace App\Generation\Domain\Port;

use App\Generation\Domain\Model\SyncLogEntry;

interface SyncLogRepository
{
    public function add(SyncLogEntry $entry): void;

    /**
     * @return list<SyncLogEntry>
     */
    public function forGeneration(string $generationId): array;

    /**
     * @return list<SyncLogEntry>
     */
    public function forOwner(string $ownerId, int $limit = 100): array;
}
