<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Exception;

use App\Shared\Domain\Exception\DomainException;

final class IncompatibleOptions extends DomainException
{
    /**
     * @param list<string> $violations
     */
    public function __construct(public readonly array $violations)
    {
        parent::__construct('Configuration invalide : '.implode(' ', $violations));
    }
}
