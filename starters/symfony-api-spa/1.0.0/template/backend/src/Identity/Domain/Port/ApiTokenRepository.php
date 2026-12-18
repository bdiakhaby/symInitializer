<?php

declare(strict_types=1);

namespace App\Identity\Domain\Port;

use App\Identity\Domain\Model\ApiToken;

interface ApiTokenRepository
{
    public function save(ApiToken $token): void;

    public function remove(ApiToken $token): void;

    public function byHash(string $tokenHash): ?ApiToken;

    public function removeExpired(\DateTimeImmutable $now): int;
}
