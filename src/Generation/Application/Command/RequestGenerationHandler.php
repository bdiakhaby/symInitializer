<?php

declare(strict_types=1);

namespace App\Generation\Application\Command;

use App\Catalog\Application\Query\GetStarterVersionHandler;
use App\Generation\Application\Port\GenerationQueue;
use App\Generation\Application\Service\GenerationQuota;
use App\Generation\Domain\Exception\InvalidGenerationRequest;
use App\Generation\Domain\Model\CommitMode;
use App\Generation\Domain\Model\Generation;
use App\Generation\Domain\Model\GenerationRequest;
use App\Generation\Domain\Model\ProjectSettings;
use App\Generation\Domain\Model\RemoteTarget;
use App\Generation\Domain\Port\GenerationRepository;
use App\Shared\Application\Port\AuditTrail;
use App\Shared\Application\Port\IdGenerator;
use Psr\Clock\ClockInterface;

final readonly class RequestGenerationHandler
{
    public function __construct(
        private GetStarterVersionHandler $starters,
        private GenerationRepository $generations,
        private GenerationQueue $queue,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditTrail $audit,
        private GenerationQuota $quota,
    ) {
    }

    public function __invoke(RequestGeneration $command): string
    {
        $request = $this->buildRequest($command);

        $this->quota->assertCanEnqueue($command->ownerId);

        $generation = Generation::requested($this->ids->next(), $command->ownerId, $request, $this->clock->now());
        $this->generations->save($generation);
        $this->audit->record($command->ownerId, 'generation.requested', [
            'generation' => $generation->id(),
            'starter' => $request->starterId.'@'.$request->starterVersion,
            'mode' => $request->commitMode->value,
            'remote' => null === $request->remote ? null : $request->remote->provider.':'.$request->remote->namespace.'/'.$request->project->repositoryName,
        ]);
        $this->queue->enqueue($generation->id());

        return $generation->id();
    }

    public function buildRequest(RequestGeneration $command): GenerationRequest
    {
        $starter = ($this->starters)($command->starterId, $command->starterVersion);
        $mode = CommitMode::tryFrom($command->commitMode) ?? throw new InvalidGenerationRequest('Mode de gestion des commits inconnu.');
        $remote = null;
        if (CommitMode::LocalAndRemote === $mode) {
            if (null === $command->provider || null === $command->namespace || '' === $command->namespace) {
                throw new InvalidGenerationRequest('Le mode B exige un fournisseur Git et une organisation ou un groupe.');
            }
            $remote = new RemoteTarget($command->provider, $command->namespace, $command->createRepository, $command->privateRepository);
        }

        return new GenerationRequest(
            $starter->starterId,
            $starter->version,
            new ProjectSettings($command->projectName, $command->description, $command->vendor, $command->repositoryName),
            $starter->resolveOptions($command->options),
            $mode,
            $remote,
        );
    }
}
