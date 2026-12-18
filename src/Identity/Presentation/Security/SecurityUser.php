<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Security;

use App\Identity\Domain\Model\User;
use LogicException;
use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Adaptateur entre le modèle de domaine User et Symfony Security :
 * le domaine ne dépend pas du composant Security.
 */
final readonly class SecurityUser implements UserInterface, PasswordAuthenticatedUserInterface, EquatableInterface
{
    /**
     * @param list<string> $roles
     */
    public function __construct(
        public string $id,
        private string $email,
        private string $passwordHash,
        private array $roles,
        public bool $enabled,
    ) {
    }

    public static function fromDomain(User $user): self
    {
        return new self($user->id(), $user->email()->value, $user->passwordHash(), $user->roles(), $user->isEnabled());
    }

    public function getUserIdentifier(): string
    {
        if ('' === $this->email) {
            throw new LogicException('Utilisateur sans identifiant.');
        }

        return $this->email;
    }

    public function getRoles(): array
    {
        return $this->roles;
    }

    public function getPassword(): string
    {
        return $this->passwordHash;
    }

    public function isEqualTo(UserInterface $user): bool
    {
        return $user instanceof self
            && $user->id === $this->id
            && $user->getPassword() === $this->passwordHash
            && $user->enabled === $this->enabled
            && $user->getRoles() === $this->roles;
    }

    public function eraseCredentials(): void
    {
    }
}
