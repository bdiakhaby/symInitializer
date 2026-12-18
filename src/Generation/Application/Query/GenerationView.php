<?php

declare(strict_types=1);

namespace App\Generation\Application\Query;

use App\Generation\Domain\Model\Generation;
use App\Generation\Domain\Model\GenerationRequest;
use App\Generation\Domain\Model\GenerationStatus;
use App\Generation\Domain\Model\Step;
use App\Generation\Domain\Model\SyncLogEntry;
use DateTimeImmutable;

final readonly class GenerationView
{
    /**
     * @param list<array{key: string, label: string, state: string, message: string}>                                $steps
     * @param list<array{name: string, archive: string, fingerprint: string, remote_url: ?string, web_url: ?string}> $projects
     * @param list<SyncLogEntry>                                                                                     $syncLog
     */
    public function __construct(
        public string $id,
        public GenerationStatus $status,
        public GenerationRequest $request,
        public array $steps,
        public array $projects,
        public ?string $fingerprint,
        public ?string $error,
        public int $attempts,
        public DateTimeImmutable $requestedAt,
        public ?DateTimeImmutable $finishedAt,
        public array $syncLog,
    ) {
    }

    /**
     * @param list<SyncLogEntry> $syncLog
     */
    public static function from(Generation $generation, array $syncLog): self
    {
        $steps = [];
        foreach ($generation->steps() as $key => $step) {
            $steps[] = ['key' => $key, 'label' => Step::from($key)->label(), 'state' => $step['state'], 'message' => $step['message']];
        }

        return new self(
            $generation->id(),
            $generation->status(),
            $generation->request(),
            $steps,
            $generation->projects(),
            $generation->fingerprint(),
            $generation->error(),
            $generation->attempts(),
            $generation->requestedAt(),
            $generation->finishedAt(),
            $syncLog,
        );
    }

    public function progress(): int
    {
        $finished = \count(array_filter($this->steps, static fn (array $s): bool => \in_array($s['state'], ['done', 'warning', 'skipped'], true)));

        return (int) round(100 * $finished / max(1, \count($this->steps)));
    }
}
