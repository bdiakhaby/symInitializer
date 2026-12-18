<?php

declare(strict_types=1);

namespace App\Shared\Application\Port;

interface IdGenerator
{
    public function next(): string;
}
