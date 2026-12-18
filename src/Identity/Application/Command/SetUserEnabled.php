<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

final readonly class SetUserEnabled
{
    public function __construct(public string $actorId, public string $userId, public bool $enabled)
    {
    }
}
