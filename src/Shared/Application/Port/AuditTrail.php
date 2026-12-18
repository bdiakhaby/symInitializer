<?php

declare(strict_types=1);

namespace App\Shared\Application\Port;

use App\Shared\Domain\Model\AuditEntry;

interface AuditTrail
{
    /**
     * @param array<string, scalar|null> $context
     */
    public function record(?string $userId, string $action, array $context = []): void;

    /**
     * @return list<AuditEntry>
     */
    public function latest(int $limit = 100): array;
}
