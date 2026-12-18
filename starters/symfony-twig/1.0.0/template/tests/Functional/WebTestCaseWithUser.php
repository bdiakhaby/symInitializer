<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Identity\Domain\Model\User;
use App\Identity\Domain\Port\UserRepository;
use App\Identity\Presentation\Security\SecurityUser;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

abstract class WebTestCaseWithUser extends WebTestCase
{
    protected function createUser(KernelBrowser $client, string $email, string $password = 'correct-horse-battery'): User
    {
        $container = $client->getContainer();
        $hash = $container->get(PasswordHasherFactoryInterface::class)->getPasswordHasher(PasswordAuthenticatedUserInterface::class)->hash($password);
        $user = new User(\sprintf('0193f0b4-0000-7000-8000-%012d', random_int(1, 999_999_999)), $email, $hash);
        $container->get(UserRepository::class)->save($user);

        return $user;
    }

    protected function logIn(KernelBrowser $client, User $user): void
    {
        $client->loginUser(SecurityUser::fromDomain($user));
    }
}
