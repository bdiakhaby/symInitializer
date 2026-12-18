<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Application\Port\PasswordVerifier;
use App\Identity\Domain\Model\User;
use Symfony\Component\PasswordHasher\Exception\InvalidPasswordException;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

final readonly class SymfonyPasswordVerifier implements PasswordVerifier
{
    public function __construct(private PasswordHasherFactoryInterface $hashers)
    {
    }

    public function isValid(User $user, #[\SensitiveParameter] string $plainPassword): bool
    {
        return $this->hashers->getPasswordHasher(PasswordAuthenticatedUserInterface::class)->verify($user->passwordHash(), $plainPassword);
    }

    public function spendEquivalentTime(#[\SensitiveParameter] string $plainPassword): void
    {
        // Un hachage, du même coût qu'une vérification, à chaque appel. Un mot de passe trop long est refusé
        // sans calcul, comme le fait verify() pour un compte existant : même durée, même réponse.
        try {
            $this->hashers->getPasswordHasher(PasswordAuthenticatedUserInterface::class)->hash($plainPassword);
        } catch (InvalidPasswordException) {
        }
    }
}
