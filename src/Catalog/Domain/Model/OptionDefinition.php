<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Model;

use App\Catalog\Domain\Exception\InvalidManifest;

final readonly class OptionDefinition
{
    /**
     * @param array<array-key, string> $choices valeur => libellé (PHP convertit les clés numériques comme « 21 » en entiers)
     */
    public function __construct(
        public string $key,
        public string $label,
        public array $choices,
        public string $default,
        public string $help = '',
        public string $group = 'technical',
        /** Option proposée seulement si cette condition est vraie (ex. version d'Angular si frontend = angular). */
        public ?Condition $visibleWhen = null,
        /** Produit dont seules les versions maintenues sont proposées (symfony, angular, react…). */
        public ?string $releases = null,
    ) {
        if (!preg_match('/^[a-z][a-z0-9_]{0,40}$/', $key)) {
            throw new InvalidManifest(\sprintf('Clé d\'option invalide « %s ».', $key));
        }
        if ([] === $choices || !\array_key_exists($default, $choices)) {
            throw new InvalidManifest(\sprintf('L\'option « %s » doit proposer des choix incluant sa valeur par défaut.', $key));
        }
    }

    /**
     * @param array<array-key, string> $choices
     */
    public function withChoices(array $choices, string $default, ?string $label = null): self
    {
        return new self($this->key, $label ?? $this->label, $choices, $default, $this->help, $this->group, $this->visibleWhen, $this->releases);
    }

    /**
     * @param array<string, string> $options
     */
    public function isVisible(array $options): bool
    {
        return null === $this->visibleWhen || $this->visibleWhen->matches($options);
    }

    public function accepts(string $value): bool
    {
        return \array_key_exists($value, $this->choices);
    }

    public function labelOf(string $value): string
    {
        return $this->choices[$value] ?? $value;
    }
}
