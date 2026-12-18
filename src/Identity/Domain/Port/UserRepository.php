<?php

declare(strict_types=1);

namespace App\Identity\Domain\Port;

use App\Identity\Domain\Model\Email;
use App\Identity\Domain\Model\User;

interface UserRepository
{
    public function save(User $user): void;

    public function byId(string $id): ?User;

    public function byEmail(Email $email): ?User;

    /**
     * @return list<User>
     */
    public function all(): array;
}
