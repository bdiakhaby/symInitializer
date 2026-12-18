<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Model;

use App\Catalog\Domain\Exception\IncompatibleOptions;
use App\Catalog\Domain\Exception\InvalidManifest;
use DateTimeImmutable;

/**
 * Version immuable d'un starter : métadonnées affichées, options proposées,
 * règles de compatibilité et règles de génération (cahier des charges §6.2, §6.3, §7.1).
 */
final readonly class StarterVersion
{
    /**
     * @param list<string>                    $technologies
     * @param list<string>                    $features
     * @param array<string, OptionDefinition> $options
     * @param list<CompatibilityRule>         $constraints
     * @param list<FileRule>                  $fileRules
     * @param list<PathMove>                  $moves
     * @param list<ProjectSplit>              $splits
     * @param list<string>                    $requiredFiles
     * @param array<string, string>           $namesByChoice nom affiché selon la valeur de l'option $nameOption
     */
    public function __construct(
        public string $starterId,
        public string $version,
        public string $name,
        public string $summary,
        public string $description,
        public string $architecture,
        public array $technologies,
        public array $features,
        public DateTimeImmutable $releasedAt,
        public bool $maintained,
        public array $options,
        public array $constraints,
        public array $fileRules,
        public array $moves,
        public array $splits,
        public array $requiredFiles,
        public string $templateLocation,
        public ?string $nameOption = null,
        public array $namesByChoice = [],
    ) {
        if (!preg_match('/^[a-z][a-z0-9-]{1,40}$/', $starterId)) {
            throw new InvalidManifest(\sprintf('Identifiant de starter invalide « %s ».', $starterId));
        }
        if (null !== $nameOption && (!isset($options[$nameOption]) || [] !== array_diff_key($namesByChoice, $options[$nameOption]->choices))) {
            throw new InvalidManifest(\sprintf('display_name du starter « %s » : option ou valeurs inconnues.', $starterId));
        }
        if (!preg_match('/^\d+\.\d+\.\d+$/', $version)) {
            throw new InvalidManifest(\sprintf('Version invalide « %s » (SemVer attendu).', $version));
        }
    }

    /**
     * Nom du starter tel que configuré (ex. « Symfony API + Angular ») : seul point de calcul,
     * utilisé par le récapitulatif, le suivi, le résultat et l'historique. Le catalogue garde $name.
     *
     * @param array<string, string> $options options choisies (les valeurs par défaut complètent)
     */
    public function displayName(array $options): string
    {
        if (null === $this->nameOption) {
            return $this->name;
        }
        $value = $options[$this->nameOption] ?? $this->options[$this->nameOption]->default;

        return $this->namesByChoice[$value] ?? $this->name;
    }

    /**
     * Complète avec les valeurs par défaut puis vérifie valeurs et compatibilités.
     *
     * @param array<string, string> $input
     *
     * @return array<string, string>
     */
    public function resolveOptions(array $input): array
    {
        $resolved = [];
        $violations = [];
        foreach ($this->options as $key => $definition) {
            $value = $input[$key] ?? $definition->default;
            if (null !== $definition->visibleWhen && !$definition->accepts($value)) {
                $value = $definition->default; // option masquée : réévaluée ci-dessous
            }
            if (!$definition->accepts($value)) {
                $violations[] = \sprintf('Valeur « %s » non proposée pour « %s ».', $value, $definition->label);
                continue;
            }
            $resolved[$key] = $value;
        }
        // Une option non applicable (ex. version de React quand Angular est choisi) garde sa valeur par défaut.
        foreach ($this->options as $key => $definition) {
            if (isset($resolved[$key]) && !$definition->isVisible($resolved)) {
                $resolved[$key] = $definition->default;
            }
        }
        foreach (array_diff_key($input, $this->options) as $key => $value) {
            $violations[] = \sprintf('Option inconnue « %s ».', $key);
        }
        if ([] === $violations) {
            foreach ($this->constraints as $rule) {
                if (!$rule->isSatisfiedBy($resolved)) {
                    $violations[] = $rule->message;
                }
            }
        }
        if ([] !== $violations) {
            throw new IncompatibleOptions($violations);
        }

        return $resolved;
    }

    /**
     * Options applicables aux choix donnés (les autres sont masquées dans l'assistant et le récapitulatif).
     *
     * @param array<string, string> $options
     *
     * @return array<string, OptionDefinition>
     */
    public function visibleOptions(array $options): array
    {
        $options += $this->defaults();

        return array_filter($this->options, static fn (OptionDefinition $o): bool => $o->isVisible($options));
    }

    /**
     * @return array<string, string>
     */
    public function defaults(): array
    {
        return array_map(static fn (OptionDefinition $o): string => $o->default, $this->options);
    }
}
