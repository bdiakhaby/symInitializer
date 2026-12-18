<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\System;

use App\Shared\Domain\Port\Clock;

final class SystemClock implements Clock
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }
}
