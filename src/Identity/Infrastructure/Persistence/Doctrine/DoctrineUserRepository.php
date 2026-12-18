<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence\Doctrine;

use App\Identity\Domain\Model\Email;
use App\Identity\Domain\Model\User;
use App\Identity\Domain\Port\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineUserRepository implements UserRepository
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function save(User $user): void
    {
        $this->em->persist($user);
        $this->em->flush();
    }

    public function byId(string $id): ?User
    {
        return $this->em->find(User::class, $id);
    }

    public function byEmail(Email $email): ?User
    {
        return $this->em->getRepository(User::class)->findOneBy(['email' => $email->value]);
    }

    public function all(): array
    {
        /** @var list<User> */
        return $this->em->getRepository(User::class)->findBy([], ['registeredAt' => 'ASC']);
    }
}
