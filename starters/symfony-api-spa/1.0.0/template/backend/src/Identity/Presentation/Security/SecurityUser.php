<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Security;

use App\Identity\Domain\Model\User;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Adaptateur Symfony Security du modèle de domaine User (le domaine ignore Symfony).
 */
final readonly class SecurityUser implements UserInterface, PasswordAuthenticatedUserInterface
{
    /** @var non-empty-string */
    private string $email;

    public function __construct(public string $id, string $email, private string $passwordHash)
    {
        if ('' === $email) {
            throw new \InvalidArgumentException('Identifiant utilisateur vide.');
        }
        $this->email = $email;
    }

    public static function fromDomain(User $user): self
    {
        return new self($user->id(), $user->email(), $user->passwordHash());
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        return ['ROLE_USER'];
    }

    public function getPassword(): string
    {
        return $this->passwordHash;
    }

    public function eraseCredentials(): void
    {
    }
}
