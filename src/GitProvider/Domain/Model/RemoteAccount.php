<?php

declare(strict_types=1);

namespace App\GitProvider\Domain\Model;

final readonly class RemoteAccount
{
    public function __construct(public string $id, public string $login)
    {
    }
}
