<?php

declare(strict_types=1);

namespace App\Generation\Application\Command;

/**
 * Message asynchrone traité par le worker de génération (ADR-0006).
 */
final readonly class RunGeneration
{
    public function __construct(public string $generationId)
    {
    }
}
