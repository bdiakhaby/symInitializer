<?php

declare(strict_types=1);

namespace App\Generation\Domain\Model;

use App\Generation\Domain\Exception\InvalidGenerationRequest;

/**
 * Paramètres complets et validés d'une génération. Deux demandes égales
 * produisent un résultat identique (cahier des charges §7.1, AC-18).
 */
final readonly class GenerationRequest
{
    /**
     * @param array<string, string> $options options techniques résolues par le catalogue
     */
    public function __construct(
        public string $starterId,
        public string $starterVersion,
        public ProjectSettings $project,
        public array $options,
        public CommitMode $commitMode,
        public ?RemoteTarget $remote = null,
    ) {
        if (CommitMode::LocalAndRemote === $commitMode && null === $remote) {
            throw new InvalidGenerationRequest('Le mode B exige un dépôt distant de destination.');
        }
        if (CommitMode::LocalOnly === $commitMode && null !== $remote) {
            throw new InvalidGenerationRequest('Le mode A ne publie rien : aucun dépôt distant ne doit être indiqué.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $options = $this->options;
        ksort($options);

        return [
            'starter' => ['id' => $this->starterId, 'version' => $this->starterVersion],
            'project' => [
                'name' => $this->project->name,
                'description' => $this->project->description,
                'vendor' => $this->project->vendor,
                'repository' => $this->project->repositoryName,
            ],
            'options' => $options,
            'commit_mode' => $this->commitMode->value,
            'remote' => $this->remote?->toArray(),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array{starter: array{id: string, version: string}, project: array{name: string, description: string, vendor: string, repository: string}, options: array<string, string>, commit_mode: string, remote: array{provider: string, namespace: string, create: bool, private?: bool}|null} $data */
        return new self(
            $data['starter']['id'],
            $data['starter']['version'],
            new ProjectSettings($data['project']['name'], $data['project']['description'], $data['project']['vendor'], $data['project']['repository']),
            $data['options'],
            CommitMode::from($data['commit_mode']),
            null === $data['remote'] ? null : RemoteTarget::fromArray($data['remote']),
        );
    }
}
