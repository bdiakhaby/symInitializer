<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Model;

use App\Catalog\Domain\Exception\InvalidManifest;

/**
 * Branche stable et maintenue de Symfony (source : symfony.com/releases.json, ou liste de repli).
 */
final readonly class SymfonyRelease
{
    public function __construct(
        public string $version,
        public bool $lts,
        public ?string $endOfMaintenance,
        public string $minPhp,
        public bool $securityFixesOnly = false,
    ) {
        if (!preg_match('/^\d+\.\d+$/', $version) || !preg_match('/^\d+\.\d+(\.\d+)?$/', $minPhp)) {
            throw new InvalidManifest(\sprintf('Version Symfony « %s » ou PHP minimum « %s » invalide.', $version, $minPhp));
        }
    }

    public function label(bool $latest): string
    {
        $label = 'Symfony '.$this->version.($this->lts ? ' LTS' : '');
        $details = array_filter([
            $latest ? 'dernière version stable' : null,
            $this->securityFixesOnly ? 'correctifs de sécurité uniquement' : null,
            null !== $this->endOfMaintenance ? ($this->securityFixesOnly ? 'jusqu\'en ' : 'maintenue jusqu\'en ').$this->endOfMaintenance : null,
        ]);

        return [] === $details ? $label : $label.' — '.implode(', ', $details);
    }

    public function acceptsPhp(string $phpVersion): bool
    {
        return version_compare($phpVersion, $this->minPhp, '>=') || str_starts_with($this->minPhp, $phpVersion.'.');
    }
}
