<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\DataFixtures;

use App\Identity\Domain\Model\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

/**
 * Compte de démonstration pour le développement : demo@example.com / demo-password.
 */
final class UserFixtures extends Fixture
{
    public const string DEMO_USER_ID = '0193f0b4-7c5e-7000-8000-000000000001';

    public function __construct(private readonly PasswordHasherFactoryInterface $hashers)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $hash = $this->hashers->getPasswordHasher(PasswordAuthenticatedUserInterface::class)->hash('demo-password');
        $manager->persist(new User(self::DEMO_USER_ID, 'demo@example.com', $hash));
        $manager->flush();
    }
}
