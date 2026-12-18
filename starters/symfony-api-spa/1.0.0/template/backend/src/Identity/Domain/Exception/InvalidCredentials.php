<?php

declare(strict_types=1);

namespace App\Identity\Domain\Exception;

use App\Shared\Domain\Exception\UnauthorizedException;

final class InvalidCredentials extends UnauthorizedException
{
    public function __construct()
    {
        // Message identique que l'e-mail existe ou non : pas d'énumération des comptes.
        parent::__construct('Identifiants invalides.');
    }
}
