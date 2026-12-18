<?php

declare(strict_types=1);

namespace App\Identity\Domain\Model;

use DateTimeImmutable;

final class User
{
    public const string ROLE_USER = 'ROLE_USER';
    public const string ROLE_ADMIN = 'ROLE_ADMIN';

    private string $email;

    /**
     * @param list<string> $roles
     */
    private function __construct(
        private string $id,
        Email $email,
        private string $passwordHash,
        private array $roles,
        private bool $enabled,
        private DateTimeImmutable $registeredAt,
    ) {
        $this->email = $email->value;
    }

    public static function register(string $id, Email $email, string $passwordHash, DateTimeImmutable $now): self
    {
        return new self($id, $email, $passwordHash, [self::ROLE_USER], true, $now);
    }

    public function id(): string
    {
        return $this->id;
    }

    public function email(): Email
    {
        return new Email($this->email);
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    /**
     * @return list<string>
     */
    public function roles(): array
    {
        return $this->roles;
    }

    public function isAdmin(): bool
    {
        return \in_array(self::ROLE_ADMIN, $this->roles, true);
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function registeredAt(): DateTimeImmutable
    {
        return $this->registeredAt;
    }

    public function grantAdmin(): void
    {
        if (!$this->isAdmin()) {
            $this->roles[] = self::ROLE_ADMIN;
        }
    }

    public function disable(): void
    {
        $this->enabled = false;
    }

    public function enable(): void
    {
        $this->enabled = true;
    }

    public function changePasswordHash(string $passwordHash): void
    {
        $this->passwordHash = $passwordHash;
    }
}
