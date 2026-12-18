<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Model;

/**
 * « Lorsque <when>, alors <require> doit être vrai » : sert à ne proposer
 * que des combinaisons compatibles (cahier des charges §6.3).
 */
final readonly class CompatibilityRule
{
    public function __construct(public Condition $when, public Condition $require, public string $message)
    {
    }

    /**
     * @param array<string, string> $options
     */
    public function isSatisfiedBy(array $options): bool
    {
        return !$this->when->matches($options) || $this->require->matches($options);
    }
}
