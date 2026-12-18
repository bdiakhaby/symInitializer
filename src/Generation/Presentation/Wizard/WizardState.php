<?php

declare(strict_types=1);

namespace App\Generation\Presentation\Wizard;

use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Brouillon de l'assistant, conservé en session par starter.
 *
 * @phpstan-type Draft array{version: ?string, project: array<string, string>, options: array<string, string>, git: array<string, mixed>, completed: list<string>}
 */
final class WizardState
{
    public const array STEPS = [
        'project' => 'Projet',
        'options' => 'Options techniques',
        'git' => 'Stratégie Git',
        'repository' => 'Dépôt de destination',
        'recap' => 'Récapitulatif',
    ];

    /**
     * @param Draft $draft
     */
    private function __construct(private readonly SessionInterface $session, private readonly string $starterId, private array $draft)
    {
    }

    public static function load(SessionInterface $session, string $starterId): self
    {
        /** @var Draft|null $draft */
        $draft = $session->get(self::key($starterId));

        return new self($session, $starterId, $draft ?? ['version' => null, 'project' => [], 'options' => [], 'git' => ['mode' => 'local'], 'completed' => []]);
    }

    public function reset(): void
    {
        $this->session->remove(self::key($this->starterId));
    }

    /**
     * @return Draft
     */
    public function draft(): array
    {
        return $this->draft;
    }

    /**
     * @param array<string, mixed> $values
     */
    public function update(string $section, array $values, string $completedStep): void
    {
        match ($section) {
            'version' => $this->draft['version'] = isset($values['version']) ? (string) $values['version'] : null,
            'project' => $this->draft['project'] = array_map(strval(...), $values) + $this->draft['project'],
            'options' => $this->draft['options'] = array_map(strval(...), $values) + $this->draft['options'],
            'git' => $this->draft['git'] = $values + $this->draft['git'],
            default => throw new InvalidArgumentException('Section inconnue : '.$section),
        };
        if (!\in_array($completedStep, $this->draft['completed'], true)) {
            $this->draft['completed'][] = $completedStep;
        }
        $this->session->set(self::key($this->starterId), $this->draft);
    }

    public function isCompleted(string $step): bool
    {
        return \in_array($step, $this->draft['completed'], true);
    }

    public function isRemote(): bool
    {
        return 'remote' === ($this->draft['git']['mode'] ?? 'local');
    }

    private static function key(string $starterId): string
    {
        return 'wizard.'.$starterId;
    }
}
