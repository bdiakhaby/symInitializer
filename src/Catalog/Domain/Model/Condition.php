<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Model;

/**
 * Condition sur les options : toutes les clés doivent correspondre à l'une des valeurs listées.
 * Une condition vide est toujours vraie.
 */
final readonly class Condition
{
    /**
     * @param array<string, list<string>> $expected
     */
    public function __construct(public array $expected = [])
    {
    }

    /**
     * @param array<string, mixed> $raw
     */
    public static function fromArray(array $raw): self
    {
        $expected = [];
        foreach ($raw as $key => $values) {
            $expected[(string) $key] = array_values(array_map(strval(...), \is_array($values) ? $values : [$values]));
        }

        return new self($expected);
    }

    /**
     * @param array<string, string> $options
     */
    public function matches(array $options): bool
    {
        foreach ($this->expected as $key => $values) {
            if (!\in_array($options[$key] ?? null, $values, true)) {
                return false;
            }
        }

        return true;
    }

    public function describe(): string
    {
        $parts = [];
        foreach ($this->expected as $key => $values) {
            $parts[] = $key.' ∈ {'.implode(', ', $values).'}';
        }

        return implode(' et ', $parts);
    }
}
