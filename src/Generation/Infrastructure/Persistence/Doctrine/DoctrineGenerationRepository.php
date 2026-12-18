<?php

declare(strict_types=1);

namespace App\Generation\Infrastructure\Persistence\Doctrine;

use App\Generation\Domain\Model\Generation;
use App\Generation\Domain\Model\GenerationStatus;
use App\Generation\Domain\Port\GenerationRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineGenerationRepository implements GenerationRepository
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function save(Generation $generation): void
    {
        $this->em->persist($generation);
        $this->em->flush();
    }

    public function byId(string $id): ?Generation
    {
        return $this->em->find(Generation::class, $id);
    }

    public function byOwner(string $ownerId, int $limit = 50): array
    {
        /** @var list<Generation> */
        return $this->em->getRepository(Generation::class)->findBy(['ownerId' => $ownerId], ['requestedAt' => 'DESC'], $limit);
    }

    public function countActiveFor(string $ownerId): int
    {
        return $this->em->getRepository(Generation::class)->count([
            'ownerId' => $ownerId,
            'status' => [GenerationStatus::Pending->value, GenerationStatus::Running->value],
        ]);
    }

    public function countRequestedSince(string $ownerId, DateTimeImmutable $since): int
    {
        return (int) $this->em->createQueryBuilder()
            ->select('COUNT(g.id)')
            ->from(Generation::class, 'g')
            ->where('g.ownerId = :owner')
            ->andWhere('g.requestedAt >= :since')
            ->setParameter('owner', $ownerId)
            ->setParameter('since', $since, 'datetime_immutable')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
