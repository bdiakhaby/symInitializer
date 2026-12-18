<?php

declare(strict_types=1);

namespace App\GitProvider\Domain\Port;

use App\GitProvider\Domain\Model\GitConnection;

interface GitConnectionRepository
{
    public function save(GitConnection $connection): void;

    public function remove(GitConnection $connection): void;

    public function byId(string $id): ?GitConnection;

    public function forUserAndProvider(string $userId, string $provider): ?GitConnection;

    /**
     * @return list<GitConnection>
     */
    public function forUser(string $userId): array;
}
