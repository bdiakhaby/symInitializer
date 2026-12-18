<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exception;

/**
 * Exception métier : son message est destiné à l'utilisateur et traduit en réponse
 * HTTP cohérente par la couche Presentation (gestion centralisée des exceptions).
 */
abstract class DomainException extends \DomainException
{
}
