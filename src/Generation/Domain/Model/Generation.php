<?php

declare(strict_types=1);

namespace App\Generation\Domain\Model;

use App\Generation\Domain\Exception\GenerationStateException;
use DateTimeImmutable;

/**
 * Agrégat : une demande de génération, son exécution étape par étape et son résultat.
 */
final class Generation
{
    public const int MAX_ATTEMPTS = 5;

    private string $status;

    /** @var array<string, array{state: string, message: string}> */
    private array $steps = [];

    private ?string $fingerprint = null;

    /** @var list<array{name: string, archive: string, fingerprint: string, remote_url: ?string, web_url: ?string}> */
    private array $projects = [];

    private ?string $error = null;

    private int $attempts = 0;

    private ?DateTimeImmutable $startedAt = null;

    private ?DateTimeImmutable $finishedAt = null;

    /**
     * @param array<string, mixed> $request
     */
    private function __construct(
        private string $id,
        private string $ownerId,
        private array $request,
        private DateTimeImmutable $requestedAt,
    ) {
        $this->status = GenerationStatus::Pending->value;
        $this->resetSteps();
    }

    public static function requested(string $id, string $ownerId, GenerationRequest $request, DateTimeImmutable $now): self
    {
        return new self($id, $ownerId, $request->toArray(), $now);
    }

    public function start(DateTimeImmutable $now): void
    {
        if (GenerationStatus::Pending !== $this->status()) {
            throw new GenerationStateException('Seule une génération en attente peut démarrer.');
        }
        $this->status = GenerationStatus::Running->value;
        $this->startedAt = $now;
        $this->finishedAt = null;
        $this->error = null;
        ++$this->attempts;
    }

    public function stepStarted(Step $step): void
    {
        $this->setStep($step, StepState::Running, '');
    }

    public function stepCompleted(Step $step, string $message = '', bool $warning = false): void
    {
        $this->setStep($step, $warning ? StepState::Warning : StepState::Done, $message);
    }

    public function stepSkipped(Step $step, string $message): void
    {
        $this->setStep($step, StepState::Skipped, $message);
    }

    public function fail(Step $step, string $message, DateTimeImmutable $now): void
    {
        $this->setStep($step, StepState::Failed, $message);
        $this->status = GenerationStatus::Failed->value;
        $this->error = $message;
        $this->finishedAt = $now;
    }

    /**
     * @param list<array{name: string, archive: string, fingerprint: string, remote_url: ?string, web_url: ?string}> $projects
     */
    public function succeed(string $fingerprint, array $projects, DateTimeImmutable $now): void
    {
        if (GenerationStatus::Running !== $this->status()) {
            throw new GenerationStateException('Seule une génération en cours peut réussir.');
        }
        $this->status = GenerationStatus::Succeeded->value;
        $this->fingerprint = $fingerprint;
        $this->projects = $projects;
        $this->finishedAt = $now;
    }

    /**
     * Reprise après échec (cahier des charges §12) : les étapes sont idempotentes, on rejoue tout.
     */
    public function retry(): void
    {
        if (GenerationStatus::Failed !== $this->status()) {
            throw new GenerationStateException('Seule une génération en échec peut être relancée.');
        }
        if ($this->attempts >= self::MAX_ATTEMPTS) {
            throw new GenerationStateException(\sprintf('Nombre maximal de tentatives atteint (%d) : lancez une nouvelle génération.', self::MAX_ATTEMPTS));
        }
        $this->status = GenerationStatus::Pending->value;
        $this->error = null;
        $this->resetSteps();
    }

    public function id(): string
    {
        return $this->id;
    }

    public function ownerId(): string
    {
        return $this->ownerId;
    }

    public function isOwnedBy(string $userId): bool
    {
        return hash_equals($this->ownerId, $userId);
    }

    public function request(): GenerationRequest
    {
        return GenerationRequest::fromArray($this->request);
    }

    /**
     * @return array<string, mixed>
     */
    public function requestData(): array
    {
        return $this->request;
    }

    public function status(): GenerationStatus
    {
        return GenerationStatus::from($this->status);
    }

    /**
     * @return array<string, array{state: string, message: string}>
     */
    public function steps(): array
    {
        return $this->steps;
    }

    public function fingerprint(): ?string
    {
        return $this->fingerprint;
    }

    /**
     * @return list<array{name: string, archive: string, fingerprint: string, remote_url: ?string, web_url: ?string}>
     */
    public function projects(): array
    {
        return $this->projects;
    }

    public function error(): ?string
    {
        return $this->error;
    }

    public function attempts(): int
    {
        return $this->attempts;
    }

    public function requestedAt(): DateTimeImmutable
    {
        return $this->requestedAt;
    }

    public function startedAt(): ?DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function finishedAt(): ?DateTimeImmutable
    {
        return $this->finishedAt;
    }

    private function setStep(Step $step, StepState $state, string $message): void
    {
        $this->steps[$step->value] = ['state' => $state->value, 'message' => mb_substr($message, 0, 1000)];
    }

    private function resetSteps(): void
    {
        $this->steps = [];
        foreach (Step::cases() as $step) {
            $this->steps[$step->value] = ['state' => StepState::Pending->value, 'message' => ''];
        }
    }
}
