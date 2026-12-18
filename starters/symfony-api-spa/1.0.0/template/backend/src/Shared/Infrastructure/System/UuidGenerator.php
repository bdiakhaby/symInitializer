<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\System;

use App\Shared\Domain\Port\IdGenerator;
use Symfony\Component\Uid\Uuid;

final class UuidGenerator implements IdGenerator
{
    public function next(): string
    {
        return Uuid::v7()->toRfc4122();
    }
}
