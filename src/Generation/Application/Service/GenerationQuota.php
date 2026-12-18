<?php

declare(strict_types=1);

namespace App\Generation\Application\Service;

use App\Generation\Domain\Exception\QuotaExceeded;
use App\Generation\Domain\Port\GenerationRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Quotas de génération (cahier des charges §8, risque R9), appliqués à toute mise en file :
 * nouvelle demande comme relance.
 */
final readonly class GenerationQuota
{
    public function __construct(
        private GenerationRepository $generations,
        private ClockInterface $clock,
        #[Autowire('%symi.generation.max_active_per_user%')] private int $maxActive = 1,
        #[Autowire('%symi.generation.max_per_day%')] private int $maxPerDay = 20,
    ) {
    }

    public function assertCanEnqueue(string $ownerId): void
    {
        if ($this->generations->countActiveFor($ownerId) >= $this->maxActive) {
            throw new QuotaExceeded('Une génération est déjà en cours : attendez sa fin avant d\'en lancer une autre.');
        }
        if ($this->generations->countRequestedSince($ownerId, $this->clock->now()->modify('-1 day')) >= $this->maxPerDay) {
            throw new QuotaExceeded(\sprintf('Limite de %d générations par 24 h atteinte.', $this->maxPerDay));
        }
    }
}
