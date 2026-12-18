<?php

declare(strict_types=1);

namespace App\Identity\Application\Query;

use App\Identity\Domain\Model\User;
use DateTimeImmutable;

final readonly class UserView
{
    public function __construct(
        public string $id,
        public string $email,
        public bool $admin,
        public bool $enabled,
        public DateTimeImmutable $registeredAt,
    ) {
    }

    public static function from(User $user): self
    {
        return new self($user->id(), $user->email()->value, $user->isAdmin(), $user->isEnabled(), $user->registeredAt());
    }
}
