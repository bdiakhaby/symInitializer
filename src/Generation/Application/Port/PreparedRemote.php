<?php

declare(strict_types=1);

namespace App\Generation\Application\Port;

final readonly class PreparedRemote
{
    public function __construct(
        public string $cloneUrl,
        public string $webUrl,
        public GitCredentials $credentials,
        public bool $created,
    ) {
    }
}
