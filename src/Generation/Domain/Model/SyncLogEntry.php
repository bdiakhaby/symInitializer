<?php

declare(strict_types=1);

namespace App\Generation\Domain\Model;

use DateTimeImmutable;

/**
 * Historique des synchronisations distantes effectuées par la plateforme (cahier des charges §7.2).
 */
final class SyncLogEntry
{
    public const string PUSHED = 'pushed';
    public const string REFUSED = 'refused';
    public const string FAILED = 'failed';
    public const string PROTECTED = 'protected';

    public function __construct(
        private string $id,
        private string $generationId,
        private string $ownerId,
        private string $repository,
        private string $ref,
        private string $outcome,
        private string $message,
        private DateTimeImmutable $occurredAt,
    ) {
    }

    public function id(): string
    {
        return $this->id;
    }

    public function generationId(): string
    {
        return $this->generationId;
    }

    public function ownerId(): string
    {
        return $this->ownerId;
    }

    public function repository(): string
    {
        return $this->repository;
    }

    public function ref(): string
    {
        return $this->ref;
    }

    public function outcome(): string
    {
        return $this->outcome;
    }

    public function message(): string
    {
        return $this->message;
    }

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
