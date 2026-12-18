<?php

declare(strict_types=1);

namespace App\Generation\Application\Port;

interface TemplateRenderer
{
    /**
     * Rend un fichier « .tpl » dans un environnement isolé (ADR-0004).
     *
     * @param array<string, mixed> $variables
     *
     * @throws \App\Generation\Domain\Exception\TemplateRenderingFailed
     */
    public function render(string $template, array $variables, string $name): string;
}
