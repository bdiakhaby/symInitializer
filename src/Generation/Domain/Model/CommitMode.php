<?php

declare(strict_types=1);

namespace App\Generation\Domain\Model;

/**
 * Mode de gestion des commits (cahier des charges §7.2).
 */
enum CommitMode: string
{
    /** Mode A : dépôt local uniquement, aucune publication par la plateforme. */
    case LocalOnly = 'local';
    /** Mode B : dépôt local + publication distante limitée à develop et master. */
    case LocalAndRemote = 'remote';

    public function label(): string
    {
        return match ($this) {
            self::LocalOnly => 'Mode A — commits locaux uniquement',
            self::LocalAndRemote => 'Mode B — local + synchronisation distante (develop et master)',
        };
    }
}
