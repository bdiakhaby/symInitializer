<?php

declare(strict_types=1);

namespace App\Identity\Domain\Exception;

use App\Shared\Domain\Exception\DomainException;

final class WeakPassword extends DomainException
{
    public function __construct()
    {
        parent::__construct('Le mot de passe doit contenir au moins 12 caractères.');
    }
}
