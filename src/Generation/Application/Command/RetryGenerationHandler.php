<?php

declare(strict_types=1);

namespace App\Generation\Application\Command;

use App\Generation\Application\Port\GenerationQueue;
use App\Generation\Application\Service\GenerationQuota;
use App\Generation\Domain\Port\GenerationRepository;
use App\Shared\Application\Port\AuditTrail;
use App\Shared\Domain\Exception\AccessDenied;
use App\Shared\Domain\Exception\NotFound;

final readonly class RetryGenerationHandler
{
    public function __construct(private GenerationRepository $generations, private GenerationQueue $queue, private AuditTrail $audit, private GenerationQuota $quota)
    {
    }

    public function __invoke(string $ownerId, string $generationId): void
    {
        $generation = $this->generations->byId($generationId) ?? throw NotFound::of('Génération', $generationId);
        if (!$generation->isOwnedBy($ownerId)) {
            throw new AccessDenied('Cette génération ne vous appartient pas.');
        }
        // Une relance consomme les mêmes ressources qu'une demande : mêmes quotas.
        $this->quota->assertCanEnqueue($ownerId);
        $generation->retry();
        $this->generations->save($generation);
        $this->audit->record($ownerId, 'generation.retried', ['generation' => $generationId]);
        $this->queue->enqueue($generationId);
    }
}
