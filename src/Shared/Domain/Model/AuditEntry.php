<?php

declare(strict_types=1);

namespace App\Shared\Domain\Model;

use DateTimeImmutable;

/**
 * Trace d'une action sensible (cahier des charges §10 : journalisation des actions sensibles).
 * Ne contient jamais de secret : le contexte est fourni par l'appelant déjà épuré.
 */
final class AuditEntry
{
    /**
     * @param array<string, scalar|null> $context
     */
    public function __construct(
        private string $id,
        private ?string $userId,
        private string $action,
        private array $context,
        private DateTimeImmutable $occurredAt,
    ) {
    }

    public function id(): string
    {
        return $this->id;
    }

    public function userId(): ?string
    {
        return $this->userId;
    }

    public function action(): string
    {
        return $this->action;
    }

    /**
     * @return array<string, scalar|null>
     */
    public function context(): array
    {
        return $this->context;
    }

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
