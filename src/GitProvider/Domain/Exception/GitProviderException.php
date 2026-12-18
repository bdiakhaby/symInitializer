<?php

declare(strict_types=1);

namespace App\GitProvider\Domain\Exception;

use App\Shared\Domain\Exception\DomainException;

/**
 * Erreur fournisseur présentée à l'utilisateur (message sans jeton ni détail sensible).
 */
final class GitProviderException extends DomainException
{
    public static function notConnected(string $provider): self
    {
        return new self(\sprintf('Aucun compte %s n\'est connecté. Connectez-le depuis « Mon compte ».', ucfirst($provider)));
    }

    public static function notConfigured(string $provider): self
    {
        return new self(\sprintf('Le fournisseur %s n\'est pas configuré sur cette plateforme (identifiants OAuth absents).', ucfirst($provider)));
    }

    public static function unknown(string $provider): self
    {
        return new self(\sprintf('Fournisseur Git inconnu : %s.', $provider));
    }
}
