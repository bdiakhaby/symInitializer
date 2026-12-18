<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Security;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Point d'accès unique, pour les contrôleurs de tous les modules,
 * à l'identifiant de l'utilisateur authentifié.
 */
final readonly class CurrentUser
{
    public function __construct(private Security $security)
    {
    }

    public function id(): string
    {
        $user = $this->security->getUser();
        if (!$user instanceof SecurityUser) {
            throw new AccessDeniedException('Authentification requise.');
        }

        return $user->id;
    }

    public function idOrNull(): ?string
    {
        $user = $this->security->getUser();

        return $user instanceof SecurityUser ? $user->id : null;
    }
}
