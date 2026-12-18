<?php

declare(strict_types=1);

namespace App\Identity\Domain\Port;

use App\Identity\Domain\Model\User;

interface UserRepository
{
    public function save(User $user): void;

    public function byId(string $id): ?User;

    public function byEmail(string $email): ?User;
}
