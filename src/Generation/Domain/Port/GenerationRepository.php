<?php

declare(strict_types=1);

namespace App\Generation\Domain\Port;

use App\Generation\Domain\Model\Generation;
use DateTimeImmutable;

interface GenerationRepository
{
    public function save(Generation $generation): void;

    public function byId(string $id): ?Generation;

    /**
     * @return list<Generation> de la plus récente à la plus ancienne
     */
    public function byOwner(string $ownerId, int $limit = 50): array;

    public function countActiveFor(string $ownerId): int;

    public function countRequestedSince(string $ownerId, DateTimeImmutable $since): int;
}
