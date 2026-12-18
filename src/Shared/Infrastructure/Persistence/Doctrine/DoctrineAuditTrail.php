<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine;

use App\Shared\Application\Port\AuditTrail;
use App\Shared\Application\Port\IdGenerator;
use App\Shared\Domain\Model\AuditEntry;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

final readonly class DoctrineAuditTrail implements AuditTrail
{
    public function __construct(
        private EntityManagerInterface $em,
        private IdGenerator $ids,
        private ClockInterface $clock,
    ) {
    }

    public function record(?string $userId, string $action, array $context = []): void
    {
        $this->em->persist(new AuditEntry($this->ids->next(), $userId, $action, $context, $this->clock->now()));
        $this->em->flush();
    }

    public function latest(int $limit = 100): array
    {
        /** @var list<AuditEntry> */
        return $this->em->getRepository(AuditEntry::class)->findBy([], ['occurredAt' => 'DESC'], $limit);
    }
}
