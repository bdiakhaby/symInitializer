<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Model;

use App\Catalog\Domain\Exception\InvalidManifest;

/**
 * Version majeure maintenue d'un framework frontend (Angular, React…),
 * d'après endoflife.date ou la liste de repli de la plateforme.
 */
final readonly class FrameworkRelease
{
    public function __construct(
        public string $framework,
        public string $version,
        public ?string $endOfMaintenance,
        public bool $longTermSupportOnly = false,
    ) {
        if (!preg_match('/^\d+$/', $version) || !preg_match('/^[a-z][a-z0-9-]*$/', $framework)) {
            throw new InvalidManifest(\sprintf('Version « %s » de « %s » invalide.', $version, $framework));
        }
    }

    public function label(string $displayName, bool $latest): string
    {
        $details = array_filter([
            $latest ? 'dernière version stable' : null,
            $this->longTermSupportOnly ? 'support long terme (correctifs de sécurité)' : null,
            null !== $this->endOfMaintenance ? 'maintenue jusqu\'en '.$this->endOfMaintenance : null,
        ]);

        return $displayName.' '.$this->version.([] === $details ? '' : ' — '.implode(', ', $details));
    }
}
