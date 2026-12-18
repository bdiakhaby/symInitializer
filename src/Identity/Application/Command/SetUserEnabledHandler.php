<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Identity\Domain\Port\UserRepository;
use App\Shared\Application\Port\AuditTrail;
use App\Shared\Domain\Exception\AccessDenied;
use App\Shared\Domain\Exception\NotFound;

final readonly class SetUserEnabledHandler
{
    public function __construct(private UserRepository $users, private AuditTrail $audit)
    {
    }

    public function __invoke(SetUserEnabled $command): void
    {
        $actor = $this->users->byId($command->actorId);
        if (null === $actor || !$actor->isAdmin()) {
            throw new AccessDenied('Action réservée aux administrateurs.');
        }
        if ($command->actorId === $command->userId) {
            throw new AccessDenied('Vous ne pouvez pas désactiver votre propre compte.');
        }
        $user = $this->users->byId($command->userId) ?? throw NotFound::of('Utilisateur', $command->userId);
        $command->enabled ? $user->enable() : $user->disable();
        $this->users->save($user);
        $this->audit->record($command->actorId, $command->enabled ? 'identity.user_enabled' : 'identity.user_disabled', ['user' => $user->id()]);
    }
}
