<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Service;

use App\Catalog\Domain\Model\FrameworkRelease;
use App\Catalog\Domain\Model\StarterVersion;

/**
 * Pour chaque option déclarant « releases: <framework> » (hors Symfony, traité par SymfonyVersionPolicy) :
 * ne propose que les versions déclarées (testées) par le starter ET encore maintenues,
 * la plus récente étant présélectionnée. Sans version maintenue, le manifeste est conservé tel quel.
 */
final class FrameworkVersionPolicy
{
    private const array NAMES = ['angular' => 'Angular', 'react' => 'React', 'vue' => 'Vue.js'];

    /**
     * @param callable(string): list<FrameworkRelease> $releasesOf
     */
    public static function apply(StarterVersion $starter, callable $releasesOf): StarterVersion
    {
        $options = $starter->options;
        $changed = false;
        foreach ($options as $key => $option) {
            if (null === $option->releases || 'symfony' === $option->releases) {
                continue;
            }
            $releases = $releasesOf($option->releases);
            usort($releases, static fn (FrameworkRelease $a, FrameworkRelease $b): int => (int) $b->version <=> (int) $a->version);
            $latest = $releases[0]->version ?? null;
            $name = self::NAMES[$option->releases] ?? ucfirst($option->releases);

            $choices = [];
            foreach ($releases as $release) {
                if (\array_key_exists($release->version, $option->choices)) {
                    $choices[$release->version] = $release->label($name, $release->version === $latest);
                }
            }
            if ([] === $choices) {
                continue;
            }
            $options[$key] = $option->withChoices($choices, (string) array_key_first($choices));
            $changed = true;
        }
        if (!$changed) {
            return $starter;
        }

        return new StarterVersion(
            $starter->starterId, $starter->version, $starter->name, $starter->summary, $starter->description, $starter->architecture,
            $starter->technologies, $starter->features, $starter->releasedAt, $starter->maintained, $options, $starter->constraints,
            $starter->fileRules, $starter->moves, $starter->splits, $starter->requiredFiles, $starter->templateLocation,
            $starter->nameOption, $starter->namesByChoice,
        );
    }
}
