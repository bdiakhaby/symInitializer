<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exception;

/**
 * Échec d'authentification métier (identifiants invalides, jeton expiré) : HTTP 401.
 */
abstract class UnauthorizedException extends DomainException
{
}
