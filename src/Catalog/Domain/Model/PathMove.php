<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Model;

/**
 * Déplacement d'un préfixe de chemin sous condition (ex. « frontend-react/ » → « frontend/ »).
 */
final readonly class PathMove
{
    public function __construct(public string $from, public string $to, public Condition $when)
    {
    }
}
