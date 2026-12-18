<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exception;

/**
 * Exception métier de base : son message est destiné à l'utilisateur final
 * et est rendu tel quel par la couche Presentation (pas de détail technique).
 */
abstract class DomainException extends \DomainException
{
}
