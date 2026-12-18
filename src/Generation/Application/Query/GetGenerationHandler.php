<?php

declare(strict_types=1);

namespace App\Generation\Application\Query;

use App\Generation\Domain\Model\Generation;
use App\Generation\Domain\Port\GenerationRepository;
use App\Generation\Domain\Port\SyncLogRepository;
use App\Shared\Domain\Exception\NotFound;

final readonly class GetGenerationHandler
{
    public function __construct(private GenerationRepository $generations, private SyncLogRepository $syncLog)
    {
    }

    public function __invoke(string $ownerId, string $generationId): GenerationView
    {
        $generation = $this->owned($ownerId, $generationId);

        return GenerationView::from($generation, $this->syncLog->forGeneration($generationId));
    }

    public function owned(string $ownerId, string $generationId): Generation
    {
        $generation = $this->generations->byId($generationId) ?? throw NotFound::of('Génération', $generationId);
        if (!$generation->isOwnedBy($ownerId)) {
            // Même réponse qu'une génération inexistante : on ne révèle pas l'existence.
            throw NotFound::of('Génération', $generationId);
        }

        return $generation;
    }

    /**
     * @return list<GenerationView>
     */
    public function history(string $ownerId): array
    {
        return array_map(static fn (Generation $g): GenerationView => GenerationView::from($g, []), $this->generations->byOwner($ownerId));
    }
}
