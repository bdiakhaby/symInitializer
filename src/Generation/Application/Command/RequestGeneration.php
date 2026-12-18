<?php

declare(strict_types=1);

namespace App\Generation\Application\Command;

/**
 * Demande de génération issue de l'assistant (données brutes, validées par le handler).
 */
final readonly class RequestGeneration
{
    /**
     * @param array<string, string> $options
     */
    public function __construct(
        public string $ownerId,
        public string $starterId,
        public ?string $starterVersion,
        public string $projectName,
        public string $description,
        public string $vendor,
        public string $repositoryName,
        public array $options,
        public string $commitMode,
        public ?string $provider = null,
        public ?string $namespace = null,
        public bool $createRepository = true,
        public bool $privateRepository = true,
    ) {
    }
}
