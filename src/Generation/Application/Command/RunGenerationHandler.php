<?php

declare(strict_types=1);

namespace App\Generation\Application\Command;

use App\Catalog\Application\Query\GetStarterVersionHandler;
use App\Generation\Application\Engine\GeneratedProject;
use App\Generation\Application\Engine\ProjectGenerator;
use App\Generation\Application\Engine\StepFailed;
use App\Generation\Application\Engine\StepListener;
use App\Generation\Application\Port\ArchiveBuilder;
use App\Generation\Application\Port\GitRepository;
use App\Generation\Application\Port\RemoteRepositoryGateway;
use App\Generation\Application\Port\Workspace;
use App\Generation\Domain\Model\BranchPublicationPolicy;
use App\Generation\Domain\Model\CommitMode;
use App\Generation\Domain\Model\Generation;
use App\Generation\Domain\Model\GenerationStatus;
use App\Generation\Domain\Model\Step;
use App\Generation\Domain\Model\SyncLogEntry;
use App\Generation\Domain\Port\GenerationRepository;
use App\Generation\Domain\Port\SyncLogRepository;
use App\Shared\Application\Port\AuditTrail;
use App\Shared\Application\Port\IdGenerator;
use App\Shared\Domain\Exception\DomainException;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Throwable;

/**
 * Exécute une génération : moteur (étapes 1 à 10), puis préparation du dépôt distant
 * et publication filtrée (11 et 12) en mode B, puis archive téléchargeable.
 */
#[AsMessageHandler]
final readonly class RunGenerationHandler
{
    public function __construct(
        private GenerationRepository $generations,
        private SyncLogRepository $syncLog,
        private GetStarterVersionHandler $starters,
        private ProjectGenerator $generator,
        private Workspace $workspace,
        private GitRepository $git,
        private ArchiveBuilder $archives,
        private RemoteRepositoryGateway $remotes,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditTrail $audit,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(RunGeneration $message): void
    {
        $generation = $this->generations->byId($message->generationId);
        if (null === $generation || GenerationStatus::Pending !== $generation->status()) {
            return; // déjà traitée ou supprimée : message idempotent
        }
        $generation->start($this->clock->now());
        $this->generations->save($generation);

        $listener = $this->listenerFor($generation);
        $currentStep = Step::ReceiveParameters;
        try {
            $request = $generation->request();
            $starter = ($this->starters)($request->starterId, $request->starterVersion, maintainedOnly: false);
            $directory = $this->workspace->prepare($generation->id());
            $outcome = $this->generator->generate($starter, $request, $directory.'/projects', $listener);
            $currentStep = Step::RunChecks;

            $webUrls = [];
            $cloneUrls = [];
            if (CommitMode::LocalAndRemote === $request->commitMode && null !== $request->remote) {
                $currentStep = Step::PrepareRemote;
                $listener->started(Step::PrepareRemote);
                $prepared = [];
                foreach ($outcome->projects as $project) {
                    $prepared[$project->name] = $this->remotes->prepare($generation->ownerId(), $request->remote, $project->repositoryName, $request->project->description);
                    $webUrls[$project->name] = $prepared[$project->name]->webUrl;
                    $cloneUrls[$project->name] = $prepared[$project->name]->cloneUrl;
                }
                $listener->completed(Step::PrepareRemote, implode(', ', array_map(
                    static fn (string $name): string => $webUrls[$name].($prepared[$name]->created ? ' (créé)' : ' (existant, vide)'),
                    array_keys($prepared),
                )));

                $currentStep = Step::Publish;
                $listener->started(Step::Publish);
                $report = [];
                foreach ($outcome->projects as $project) {
                    $remote = $prepared[$project->name];
                    $this->git->configureRemote($project->directory, $remote->cloneUrl);
                    foreach (BranchPublicationPolicy::PUBLISHABLE_BRANCHES as $branch) {
                        BranchPublicationPolicy::assertPublishable($branch);
                    }
                    try {
                        $this->git->push($project->directory, BranchPublicationPolicy::PUBLISHABLE_BRANCHES, $remote->credentials);
                    } catch (Throwable $e) {
                        $this->log($generation, $remote->webUrl, 'master,develop', SyncLogEntry::FAILED, $e->getMessage());
                        throw $e;
                    }
                    $this->log($generation, $remote->webUrl, 'master,develop', SyncLogEntry::PUSHED, 'Publication initiale (sans --force).');
                    $protections = $this->remotes->protect($generation->ownerId(), $request->remote, $project->repositoryName);
                    $this->log($generation, $remote->webUrl, 'master,develop', SyncLogEntry::PROTECTED, implode(' ', $protections));
                    $report[] = $project->repositoryName.' : master et develop publiées. '.implode(' ', $protections);
                }
                $listener->completed(Step::Publish, implode(' | ', $report));
            } else {
                $listener->skipped(Step::PrepareRemote, 'Mode A : aucun dépôt distant.');
                $listener->skipped(Step::Publish, 'Mode A : aucune publication, le projet est livré en archive.');
            }

            // Emballage de l'archive : rattaché aux contrôles de génération en cas d'échec.
            $currentStep = Step::RunChecks;
            $projects = array_map(function (GeneratedProject $project) use ($generation, $webUrls, $cloneUrls): array {
                $archive = $this->workspace->archivePath($generation->id(), $project->repositoryName);
                $this->archives->zip($project->directory, $archive, $project->repositoryName);

                return [
                    'name' => $project->repositoryName,
                    'archive' => $archive,
                    'fingerprint' => $project->fingerprint,
                    'remote_url' => $cloneUrls[$project->name] ?? null,
                    'web_url' => $webUrls[$project->name] ?? null,
                ];
            }, $outcome->projects);

            $generation->succeed($outcome->fingerprint(), $projects, $this->clock->now());
            foreach ($outcome->warnings as $warning) {
                $this->logger->warning($warning, ['generation' => $generation->id()]);
            }
            $this->audit->record($generation->ownerId(), 'generation.succeeded', ['generation' => $generation->id(), 'fingerprint' => $outcome->fingerprint()]);
        } catch (StepFailed $e) {
            $generation->fail($e->step, $e->getMessage(), $this->clock->now());
            $this->logger->error('Génération en échec', ['generation' => $generation->id(), 'step' => $e->step->value, 'exception' => $e->getPrevious() ?? $e]);
        } catch (DomainException $e) {
            $generation->fail($currentStep, $e->getMessage(), $this->clock->now());
        } catch (Throwable $e) {
            $generation->fail($currentStep, 'Erreur technique : '.$e->getMessage(), $this->clock->now());
            $this->logger->error('Génération en échec', ['generation' => $generation->id(), 'exception' => $e]);
        }
        if (GenerationStatus::Failed === $generation->status()) {
            $this->audit->record($generation->ownerId(), 'generation.failed', ['generation' => $generation->id()]);
        }
        $this->generations->save($generation);
    }

    private function log(Generation $generation, string $repository, string $ref, string $outcome, string $message): void
    {
        $this->syncLog->add(new SyncLogEntry($this->ids->next(), $generation->id(), $generation->ownerId(), $repository, $ref, $outcome, mb_substr($message, 0, 1000), $this->clock->now()));
    }

    private function listenerFor(Generation $generation): StepListener
    {
        $generations = $this->generations;

        return new class($generation, $generations) implements StepListener {
            public function __construct(private readonly Generation $generation, private readonly GenerationRepository $generations)
            {
            }

            public function started(Step $step): void
            {
                $this->generation->stepStarted($step);
                $this->generations->save($this->generation);
            }

            public function completed(Step $step, string $message = '', bool $warning = false): void
            {
                $this->generation->stepCompleted($step, $message, $warning);
                $this->generations->save($this->generation);
            }

            public function skipped(Step $step, string $message): void
            {
                $this->generation->stepSkipped($step, $message);
                $this->generations->save($this->generation);
            }
        };
    }
}
