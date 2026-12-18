<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query;

use App\Catalog\Domain\Exception\UnknownStarter;
use App\Catalog\Domain\Model\StarterVersion;
use App\Catalog\Domain\Port\StarterCatalog;

/**
 * Point d'entrée public du catalogue pour les autres modules (Generation) :
 * renvoie une version maintenue, ou la dernière si aucune version n'est précisée.
 */
final readonly class GetStarterVersionHandler
{
    public function __construct(private StarterCatalog $catalog)
    {
    }

    public function __invoke(string $starterId, ?string $version = null, bool $maintainedOnly = true): StarterVersion
    {
        $starter = $this->catalog->get($starterId);
        $starterVersion = null === $version ? $starter->latest() : $starter->version($version);
        if ($maintainedOnly && !$starterVersion->maintained) {
            throw UnknownStarter::version($starterId, $starterVersion->version.' (non maintenue)');
        }

        return $starterVersion;
    }

    /**
     * Nom affiché d'un starter configuré (ex. « Symfony API + React ») ; l'identifiant si le starter n'existe plus.
     *
     * @param array<string, string> $options
     */
    public function displayName(string $starterId, string $version, array $options): string
    {
        try {
            return $this->catalog->get($starterId)->version($version)->displayName($options);
        } catch (UnknownStarter) {
            return $starterId;
        }
    }

    public function card(string $starterId): StarterCardView
    {
        return StarterCardView::from($this->catalog->get($starterId));
    }
}
