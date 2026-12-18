<?php

declare(strict_types=1);

namespace App\Generation\Application\Port;

use SensitiveParameter;

/**
 * Identifiants éphémères transmis à git via GIT_ASKPASS, jamais via l'URL (ADR-0007).
 */
final readonly class GitCredentials
{
    public function __construct(
        public string $username,
        #[SensitiveParameter] public string $token,
    ) {
    }

    public function __debugInfo(): array
    {
        return ['username' => $this->username, 'token' => '***'];
    }
}
