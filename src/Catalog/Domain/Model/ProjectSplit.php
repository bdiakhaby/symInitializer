<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Model;

/**
 * Découpe le résultat en plusieurs projets (dépôts séparés) sous condition.
 * Chaque projet reçoit les fichiers situés sous son préfixe, préfixe retiré.
 */
final readonly class ProjectSplit
{
    /**
     * @param array<string, string> $projects nom du projet (suffixe du dépôt) => préfixe
     */
    public function __construct(public Condition $when, public array $projects)
    {
    }
}
