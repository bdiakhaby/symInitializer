<?php

declare(strict_types=1);

namespace App\Identity\Domain\Exception;

use App\Shared\Domain\Exception\DomainException;

final class InvalidEmail extends DomainException
{
    public static function for(string $value): self
    {
        return new self(\sprintf('L\'adresse e-mail « %s » est invalide.', mb_substr($value, 0, 100)));
    }
}
