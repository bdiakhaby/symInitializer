<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Shared\Domain\Port\Clock;

final class FixedClock implements Clock
{
    public function __construct(private \DateTimeImmutable $now = new \DateTimeImmutable('2026-01-01 10:00:00'))
    {
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}
