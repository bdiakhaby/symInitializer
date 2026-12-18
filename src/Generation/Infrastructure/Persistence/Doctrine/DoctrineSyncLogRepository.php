<?php

declare(strict_types=1);

namespace App\Generation\Infrastructure\Persistence\Doctrine;

use App\Generation\Domain\Model\SyncLogEntry;
use App\Generation\Domain\Port\SyncLogRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineSyncLogRepository implements SyncLogRepository
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function add(SyncLogEntry $entry): void
    {
        $this->em->persist($entry);
        $this->em->flush();
    }

    public function forGeneration(string $generationId): array
    {
        /** @var list<SyncLogEntry> */
        return $this->em->getRepository(SyncLogEntry::class)->findBy(['generationId' => $generationId], ['occurredAt' => 'ASC']);
    }

    public function forOwner(string $ownerId, int $limit = 100): array
    {
        /** @var list<SyncLogEntry> */
        return $this->em->getRepository(SyncLogEntry::class)->findBy(['ownerId' => $ownerId], ['occurredAt' => 'DESC'], $limit);
    }
}
