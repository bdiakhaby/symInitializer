<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Identity\Domain\Model\ApiToken;
use App\Identity\Domain\Port\ApiTokenRepository;

final readonly class RevokeApiTokenHandler
{
    public function __construct(private ApiTokenRepository $tokens)
    {
    }

    public function __invoke(#[\SensitiveParameter] string $plainToken): void
    {
        $token = $this->tokens->byHash(ApiToken::hash($plainToken));
        if (null !== $token) {
            $this->tokens->remove($token);
        }
    }
}
