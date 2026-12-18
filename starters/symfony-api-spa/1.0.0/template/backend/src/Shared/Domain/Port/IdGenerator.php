<?php

declare(strict_types=1);

namespace App\Shared\Domain\Port;

interface IdGenerator
{
    public function next(): string;
}
