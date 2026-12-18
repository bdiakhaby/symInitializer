<?php

declare(strict_types=1);

namespace App\Identity\Application\Port;

use App\Identity\Domain\Model\User;

interface PasswordVerifier
{
    public function isValid(User $user, #[\SensitiveParameter] string $plainPassword): bool;

    /**
     * Calcule un hachage factice quand le compte n'existe pas : la réponse prend le même temps,
     * ce qui empêche de deviner les adresses inscrites en mesurant la durée de la requête.
     */
    public function spendEquivalentTime(#[\SensitiveParameter] string $plainPassword): void;
}
