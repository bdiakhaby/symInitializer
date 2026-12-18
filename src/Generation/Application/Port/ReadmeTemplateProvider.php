<?php

declare(strict_types=1);

namespace App\Generation\Application\Port;

interface ReadmeTemplateProvider
{
    /**
     * Contenu brut du modèle README de référence (cahier des charges §9), ou null s'il n'a pas été fourni.
     */
    public function content(): ?string;
}
