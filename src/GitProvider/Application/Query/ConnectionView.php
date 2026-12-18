<?php

declare(strict_types=1);

namespace App\GitProvider\Application\Query;

use DateTimeImmutable;

final readonly class ConnectionView
{
    public function __construct(
        public string $provider,
        public string $label,
        public bool $configured,
        public ?string $connectionId,
        public ?string $accountLogin,
        public ?string $scopes,
        public ?DateTimeImmutable $connectedAt,
        public ?DateTimeImmutable $expiresAt,
    ) {
    }

    public function isConnected(): bool
    {
        return null !== $this->connectionId;
    }
}
