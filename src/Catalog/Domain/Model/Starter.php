<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Model;

use App\Catalog\Domain\Exception\UnknownStarter;

final readonly class Starter
{
    /** @var list<StarterVersion> versions triées de la plus récente à la plus ancienne */
    public array $versions;

    /**
     * @param list<StarterVersion> $versions
     */
    public function __construct(public string $id, array $versions)
    {
        usort($versions, static fn (StarterVersion $a, StarterVersion $b): int => version_compare($b->version, $a->version));
        $this->versions = $versions;
    }

    public function latest(): StarterVersion
    {
        return $this->maintainedVersions()[0] ?? $this->versions[0];
    }

    /**
     * @return list<StarterVersion>
     */
    public function maintainedVersions(): array
    {
        return array_values(array_filter($this->versions, static fn (StarterVersion $v): bool => $v->maintained));
    }

    public function version(string $version): StarterVersion
    {
        foreach ($this->versions as $candidate) {
            if ($candidate->version === $version) {
                return $candidate;
            }
        }

        throw UnknownStarter::version($this->id, $version);
    }
}
