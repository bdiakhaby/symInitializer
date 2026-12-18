<?php

declare(strict_types=1);

namespace App\GitProvider\Domain\Model;

final readonly class RepositoryRef
{
    /**
     * @param list<string> $branches
     */
    public function __construct(
        public string $namespace,
        public string $name,
        public string $webUrl,
        public string $cloneUrl,
        public bool $canPush,
        public bool $private,
        public array $branches = [],
        public ?string $providerId = null,
    ) {
    }

    public function fullPath(): string
    {
        return $this->namespace.'/'.$this->name;
    }
}
