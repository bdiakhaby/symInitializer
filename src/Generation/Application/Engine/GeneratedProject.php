<?php

declare(strict_types=1);

namespace App\Generation\Application\Engine;

final readonly class GeneratedProject
{
    public function __construct(
        public string $name,
        public string $directory,
        public string $repositoryName,
        public string $fingerprint,
        public string $commit,
    ) {
    }
}
