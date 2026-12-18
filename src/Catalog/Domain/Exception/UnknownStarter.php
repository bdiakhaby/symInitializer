<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Exception;

use App\Shared\Domain\Exception\NotFound;

final class UnknownStarter extends NotFound
{
    public static function id(string $id): self
    {
        return new self(\sprintf('Starter « %s » inconnu.', $id));
    }

    public static function version(string $id, string $version): self
    {
        return new self(\sprintf('Version « %s » du starter « %s » inconnue.', $version, $id));
    }
}
