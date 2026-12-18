<?php

declare(strict_types=1);

namespace App\GitProvider\Domain\Model;

/**
 * Compte personnel, organisation (GitHub) ou groupe (GitLab) dans lequel créer un dépôt.
 */
final readonly class NamespaceRef
{
    public const string USER = 'user';
    public const string ORGANIZATION = 'organization';

    public function __construct(public string $path, public string $label, public string $kind, public ?string $providerId = null)
    {
    }
}
