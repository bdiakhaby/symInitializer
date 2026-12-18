<?php

declare(strict_types=1);

namespace App\GitProvider\Infrastructure\Persistence\Doctrine;

use App\GitProvider\Domain\Model\GitConnection;
use App\GitProvider\Domain\Port\GitConnectionRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineGitConnectionRepository implements GitConnectionRepository
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function save(GitConnection $connection): void
    {
        $this->em->persist($connection);
        $this->em->flush();
    }

    public function remove(GitConnection $connection): void
    {
        $this->em->remove($connection);
        $this->em->flush();
    }

    public function byId(string $id): ?GitConnection
    {
        return $this->em->find(GitConnection::class, $id);
    }

    public function forUserAndProvider(string $userId, string $provider): ?GitConnection
    {
        return $this->em->getRepository(GitConnection::class)->findOneBy(['userId' => $userId, 'provider' => $provider]);
    }

    public function forUser(string $userId): array
    {
        /** @var list<GitConnection> */
        return $this->em->getRepository(GitConnection::class)->findBy(['userId' => $userId], ['provider' => 'ASC']);
    }
}
