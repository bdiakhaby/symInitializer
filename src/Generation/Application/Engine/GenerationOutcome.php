<?php

declare(strict_types=1);

namespace App\Generation\Application\Engine;

final readonly class GenerationOutcome
{
    /**
     * @param list<GeneratedProject> $projects
     * @param list<string>           $warnings
     */
    public function __construct(public array $projects, public array $warnings)
    {
    }

    public function fingerprint(): string
    {
        return hash('sha256', implode("\n", array_map(static fn (GeneratedProject $p): string => $p->name.':'.$p->fingerprint, $this->projects)));
    }
}
