<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query;

use App\Catalog\Domain\Model\Starter;
use App\Catalog\Domain\Model\StarterVersion;
use DateTimeImmutable;

final readonly class StarterCardView
{
    /**
     * @param list<string> $technologies
     * @param list<string> $features
     * @param list<string> $versions
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $summary,
        public string $description,
        public string $architecture,
        public array $technologies,
        public array $features,
        public string $latestVersion,
        public DateTimeImmutable $releasedAt,
        public array $versions,
        public StarterVersion $manifest,
    ) {
    }

    public static function from(Starter $starter): self
    {
        $latest = $starter->latest();

        return new self(
            $starter->id,
            $latest->name,
            $latest->summary,
            $latest->description,
            $latest->architecture,
            $latest->technologies,
            $latest->features,
            $latest->version,
            $latest->releasedAt,
            array_map(static fn (StarterVersion $v): string => $v->version, $starter->maintainedVersions()),
            $latest,
        );
    }
}
