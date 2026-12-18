<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Service;

use App\Catalog\Domain\Model\CompatibilityRule;
use App\Catalog\Domain\Model\Condition;
use App\Catalog\Domain\Model\StarterVersion;
use App\Catalog\Domain\Model\SymfonyRelease;

/**
 * Applique à un starter la liste des versions Symfony stables et maintenues :
 *  - l'option « symfony_version » ne propose que les versions déclarées (testées) par le starter
 *    ET encore maintenues ; la plus récente est présélectionnée ;
 *  - les libellés indiquent LTS et fin de maintenance ;
 *  - une règle de compatibilité par version impose la version PHP minimale requise.
 * Un starter sans option « symfony_version » est renvoyé tel quel.
 */
final class SymfonyVersionPolicy
{
    public const string SYMFONY_OPTION = 'symfony_version';
    public const string PHP_OPTION = 'php_version';

    /**
     * @param list<SymfonyRelease> $releases branches maintenues, de la plus récente à la plus ancienne
     */
    public static function apply(StarterVersion $starter, array $releases): StarterVersion
    {
        $option = $starter->options[self::SYMFONY_OPTION] ?? null;
        if (null === $option || [] === $releases) {
            return $starter;
        }

        $byVersion = [];
        foreach ($releases as $release) {
            $byVersion[$release->version] = $release;
        }
        uksort($byVersion, static fn (string $a, string $b): int => version_compare($b, $a));
        $latest = array_key_first($byVersion);

        $choices = [];
        foreach ($byVersion as $version => $release) {
            if (\array_key_exists($version, $option->choices)) {
                $choices[$version] = $release->label($version === $latest);
            }
        }
        if ([] === $choices) {
            // Aucune version du starter n'est encore maintenue : on conserve son manifeste plutôt que de bloquer.
            return $starter;
        }
        $default = (string) array_key_first($choices);

        $options = $starter->options;
        $options[self::SYMFONY_OPTION] = $option->withChoices($choices, $default);

        $constraints = $starter->constraints;
        $php = $starter->options[self::PHP_OPTION] ?? null;
        if (null !== $php) {
            foreach (array_keys($choices) as $version) {
                $release = $byVersion[$version];
                $allowed = array_values(array_filter(array_map(strval(...), array_keys($php->choices)), $release->acceptsPhp(...)));
                if (\count($allowed) < \count($php->choices)) {
                    $constraints[] = new CompatibilityRule(
                        new Condition([self::SYMFONY_OPTION => [(string) $version]]),
                        new Condition([self::PHP_OPTION => $allowed]),
                        \sprintf('Symfony %s exige PHP %s ou supérieur.', $version, $release->minPhp),
                    );
                }
            }
        }

        return new StarterVersion(
            $starter->starterId, $starter->version, $starter->name, $starter->summary, $starter->description, $starter->architecture,
            $starter->technologies, $starter->features, $starter->releasedAt, $starter->maintained, $options, $constraints,
            $starter->fileRules, $starter->moves, $starter->splits, $starter->requiredFiles, $starter->templateLocation,
            $starter->nameOption, $starter->namesByChoice,
        );
    }
}
