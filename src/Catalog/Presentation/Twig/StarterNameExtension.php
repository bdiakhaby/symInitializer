<?php

declare(strict_types=1);

namespace App\Catalog\Presentation\Twig;

use App\Catalog\Application\Query\GetStarterVersionHandler;
use Twig\Attribute\AsTwigFunction;

/**
 * {{ starter_name(starterId, version, options) }} : nom du starter résolu selon les options choisies.
 */
final readonly class StarterNameExtension
{
    public function __construct(private GetStarterVersionHandler $starters)
    {
    }

    /**
     * @param array<string, string> $options
     */
    #[AsTwigFunction('starter_name')]
    public function starterName(string $starterId, string $version, array $options): string
    {
        return $this->starters->displayName($starterId, $version, $options);
    }
}
