<?php

declare(strict_types=1);

namespace App\Identity\Domain\Exception;

use App\Shared\Domain\Exception\DomainException;

final class InvalidEmail extends DomainException
{
    public function __construct(string $email)
    {
        parent::__construct(\sprintf('Adresse e-mail invalide : « %s ».', mb_substr($email, 0, 100)));
    }
}
