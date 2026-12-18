<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

final readonly class IssueApiTokenCommand
{
    public function __construct(public string $email, #[\SensitiveParameter] public string $password)
    {
    }
}
