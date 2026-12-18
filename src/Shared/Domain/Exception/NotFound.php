<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exception;

class NotFound extends DomainException
{
    public static function of(string $what, string $id): self
    {
        return new self(\sprintf('%s « %s » introuvable.', $what, $id));
    }
}
