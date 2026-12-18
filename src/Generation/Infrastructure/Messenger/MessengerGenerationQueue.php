<?php

declare(strict_types=1);

namespace App\Generation\Infrastructure\Messenger;

use App\Generation\Application\Command\RunGeneration;
use App\Generation\Application\Port\GenerationQueue;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class MessengerGenerationQueue implements GenerationQueue
{
    public function __construct(private MessageBusInterface $bus)
    {
    }

    public function enqueue(string $generationId): void
    {
        $this->bus->dispatch(new RunGeneration($generationId));
    }
}
