<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence\Doctrine;

use App\Identity\Domain\Model\ApiToken;
use App\Identity\Domain\Port\ApiTokenRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineApiTokenRepository implements ApiTokenRepository
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function save(ApiToken $token): void
    {
        $this->em->persist($token);
        $this->em->flush();
    }

    public function remove(ApiToken $token): void
    {
        $this->em->remove($token);
        $this->em->flush();
    }

    public function byHash(string $tokenHash): ?ApiToken
    {
        return $this->em->getRepository(ApiToken::class)->findOneBy(['tokenHash' => $tokenHash]);
    }

    public function removeExpired(\DateTimeImmutable $now): int
    {
        return (int) $this->em->createQueryBuilder()
            ->delete(ApiToken::class, 't')
            ->where('t.expiresAt <= :now')
            ->setParameter('now', $now, 'datetime_immutable')
            ->getQuery()
            ->execute();
    }
}
