<?php

declare(strict_types=1);

namespace App\Identity\Domain\Model;

/**
 * Jeton d'accès à l'API. Seule son empreinte SHA-256 est stockée : une fuite de la base
 * ne livre aucun jeton utilisable.
 */
final class ApiToken
{
    public function __construct(
        private string $id,
        private string $userId,
        private string $tokenHash,
        private \DateTimeImmutable $createdAt,
        private \DateTimeImmutable $expiresAt,
    ) {
    }

    public static function hash(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public function isValidAt(\DateTimeImmutable $now): bool
    {
        return $now < $this->expiresAt;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function userId(): string
    {
        return $this->userId;
    }

    public function tokenHash(): string
    {
        return $this->tokenHash;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function expiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }
}
