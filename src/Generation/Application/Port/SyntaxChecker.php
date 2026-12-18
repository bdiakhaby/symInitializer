<?php

declare(strict_types=1);

namespace App\Generation\Application\Port;

interface SyntaxChecker
{
    /**
     * @return string|null message d'erreur, ou null si le fichier est valide ou non vérifiable
     */
    public function check(string $path, string $content): ?string;
}
