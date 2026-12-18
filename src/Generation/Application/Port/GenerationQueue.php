<?php

declare(strict_types=1);

namespace App\Generation\Application\Port;

interface GenerationQueue
{
    public function enqueue(string $generationId): void;
}
