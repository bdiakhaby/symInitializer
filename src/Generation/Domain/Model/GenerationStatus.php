<?php

declare(strict_types=1);

namespace App\Generation\Domain\Model;

enum GenerationStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    public function isActive(): bool
    {
        return self::Pending === $this || self::Running === $this;
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Running => 'En cours',
            self::Succeeded => 'Réussie',
            self::Failed => 'Échec',
        };
    }
}
