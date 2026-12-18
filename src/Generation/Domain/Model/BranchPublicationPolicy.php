<?php

declare(strict_types=1);

namespace App\Generation\Domain\Model;

use App\Generation\Domain\Exception\ForbiddenBranchPublication;

/**
 * Règle de publication distante (cahier des charges §7.2) : seules develop et master peuvent
 * être publiées. La création de branches locales n'est jamais restreinte.
 */
final class BranchPublicationPolicy
{
    public const array PUBLISHABLE_BRANCHES = ['master', 'develop'];

    public static function isPublishable(string $ref): bool
    {
        return \in_array(self::branchName($ref), self::PUBLISHABLE_BRANCHES, true);
    }

    public static function assertPublishable(string $ref): void
    {
        if (!self::isPublishable($ref)) {
            throw new ForbiddenBranchPublication(self::branchName($ref));
        }
    }

    private static function branchName(string $ref): string
    {
        return str_starts_with($ref, 'refs/heads/') ? substr($ref, \strlen('refs/heads/')) : $ref;
    }
}
