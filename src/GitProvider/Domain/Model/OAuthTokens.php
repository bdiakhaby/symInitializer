<?php

declare(strict_types=1);

namespace App\GitProvider\Domain\Model;

use DateTimeImmutable;
use SensitiveParameter;

final readonly class OAuthTokens
{
    public function __construct(
        #[SensitiveParameter] public string $accessToken,
        #[SensitiveParameter] public ?string $refreshToken,
        public ?DateTimeImmutable $expiresAt,
        public string $scopes,
    ) {
    }

    public function __debugInfo(): array
    {
        return ['accessToken' => '***', 'refreshToken' => null === $this->refreshToken ? null : '***', 'expiresAt' => $this->expiresAt, 'scopes' => $this->scopes];
    }
}
