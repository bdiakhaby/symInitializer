<?php

declare(strict_types=1);

namespace App\Generation\Domain\Exception;

use App\Shared\Domain\Exception\DomainException;

final class ForbiddenBranchPublication extends DomainException
{
    public function __construct(public readonly string $branch)
    {
        parent::__construct(\sprintf(
            'Publication refusée : la branche « %s » doit rester locale. Seules develop et master peuvent être publiées.',
            $branch,
        ));
    }
}
