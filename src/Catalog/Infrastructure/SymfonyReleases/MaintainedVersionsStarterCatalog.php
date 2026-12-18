<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\SymfonyReleases;

use App\Catalog\Domain\Model\Starter;
use App\Catalog\Domain\Model\StarterVersion;
use App\Catalog\Domain\Port\FrameworkReleases;
use App\Catalog\Domain\Port\StarterCatalog;
use App\Catalog\Domain\Port\SymfonyReleases;
use App\Catalog\Domain\Service\FrameworkVersionPolicy;
use App\Catalog\Domain\Service\SymfonyVersionPolicy;
use App\Catalog\Infrastructure\Yaml\YamlStarterCatalog;

/**
 * Catalogue exposé au reste de la plateforme : les manifestes YAML, dont l'option
 * « symfony_version » et les options « releases: … » (Angular, React) sont restreintes
 * aux versions encore maintenues (SymfonyVersionPolicy, FrameworkVersionPolicy).
 */
final class MaintainedVersionsStarterCatalog implements StarterCatalog
{
    /** @var array<string, Starter> */
    private array $starters = [];

    public function __construct(
        private readonly YamlStarterCatalog $manifests,
        private readonly SymfonyReleases $releases,
        private readonly FrameworkReleases $frameworks,
    ) {
    }

    public function all(): array
    {
        return array_map(fn (Starter $s): Starter => $this->get($s->id), $this->manifests->all());
    }

    public function get(string $starterId): Starter
    {
        return $this->starters[$starterId] ??= new Starter(
            $starterId,
            array_map(fn (StarterVersion $v): StarterVersion => FrameworkVersionPolicy::apply(
                SymfonyVersionPolicy::apply($v, $this->releases->supported()),
                $this->frameworks->supported(...),
            ), $this->manifests->get($starterId)->versions),
        );
    }
}
