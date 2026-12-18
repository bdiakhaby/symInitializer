<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Yaml;

use App\Catalog\Domain\Exception\InvalidManifest;
use App\Catalog\Domain\Exception\UnknownStarter;
use App\Catalog\Domain\Model\CompatibilityRule;
use App\Catalog\Domain\Model\Condition;
use App\Catalog\Domain\Model\FileRule;
use App\Catalog\Domain\Model\OptionDefinition;
use App\Catalog\Domain\Model\PathMove;
use App\Catalog\Domain\Model\ProjectSplit;
use App\Catalog\Domain\Model\Starter;
use App\Catalog\Domain\Model\StarterVersion;
use App\Catalog\Domain\Port\StarterCatalog;
use DateTimeImmutable;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;

/**
 * Lit les starters depuis « <racine>/<starter>/<version>/starter.yaml » ;
 * le template de la version se trouve dans le dossier « template/ » voisin (ADR-0003, ADR-0004).
 */
final class YamlStarterCatalog implements StarterCatalog
{
    /** @var array<string, Starter>|null */
    private ?array $starters = null;

    public function __construct(
        #[Autowire('%symi.starters_dir%')] private readonly string $startersDir,
    ) {
    }

    public function all(): array
    {
        return array_values($this->load());
    }

    public function get(string $starterId): Starter
    {
        return $this->load()[$starterId] ?? throw UnknownStarter::id($starterId);
    }

    /**
     * @return array<string, Starter>
     */
    private function load(): array
    {
        if (null !== $this->starters) {
            return $this->starters;
        }

        $manifests = glob(rtrim($this->startersDir, '/').'/*/*/starter.yaml') ?: [];
        sort($manifests);
        $versionsByStarter = [];
        foreach ($manifests as $manifest) {
            $version = $this->parse($manifest);
            $versionsByStarter[$version->starterId][] = $version;
        }
        $this->starters = [];
        foreach ($versionsByStarter as $id => $versions) {
            $this->starters[$id] = new Starter($id, $versions);
        }

        return $this->starters;
    }

    private function parse(string $file): StarterVersion
    {
        $data = Yaml::parseFile($file);
        if (!\is_array($data)) {
            throw new InvalidManifest(\sprintf('Manifeste illisible : %s', $file));
        }
        $dir = \dirname($file);
        if (basename($dir) !== ($data['version'] ?? null) || basename(\dirname($dir)) !== ($data['id'] ?? null)) {
            throw new InvalidManifest(\sprintf('Le manifeste %s doit être rangé sous <id>/<version>/.', $file));
        }

        $options = [];
        foreach ($data['options'] ?? [] as $key => $option) {
            $options[(string) $key] = new OptionDefinition(
                (string) $key,
                (string) ($option['label'] ?? $key),
                array_map(strval(...), $option['choices'] ?? []),
                (string) ($option['default'] ?? ''),
                (string) ($option['help'] ?? ''),
                (string) ($option['group'] ?? 'technical'),
                isset($option['visible_when']) ? Condition::fromArray((array) $option['visible_when']) : null,
                isset($option['releases']) ? (string) $option['releases'] : null,
            );
        }

        return new StarterVersion(
            starterId: (string) $data['id'],
            version: (string) $data['version'],
            name: (string) ($data['name'] ?? $data['id']),
            summary: (string) ($data['summary'] ?? ''),
            description: trim((string) ($data['description'] ?? '')),
            architecture: (string) ($data['architecture'] ?? ''),
            technologies: array_values(array_map(strval(...), $data['technologies'] ?? [])),
            features: array_values(array_map(strval(...), $data['features'] ?? [])),
            releasedAt: new DateTimeImmutable((string) ($data['released_at'] ?? throw new InvalidManifest('released_at manquant dans '.$file))),
            maintained: (bool) ($data['maintained'] ?? true),
            options: $options,
            constraints: array_values(array_map(
                static fn (array $r): CompatibilityRule => new CompatibilityRule(Condition::fromArray($r['when'] ?? []), Condition::fromArray($r['require'] ?? []), (string) ($r['message'] ?? 'Combinaison incompatible.')),
                $data['constraints'] ?? [],
            )),
            fileRules: array_values(array_map(
                static fn (array $r): FileRule => new FileRule((string) $r['path'], Condition::fromArray($r['include_when'] ?? [])),
                $data['files'] ?? [],
            )),
            moves: array_values(array_map(
                static fn (array $r): PathMove => new PathMove((string) $r['from'], (string) $r['to'], Condition::fromArray($r['when'] ?? [])),
                $data['moves'] ?? [],
            )),
            splits: array_values(array_map(
                static fn (array $r): ProjectSplit => new ProjectSplit(Condition::fromArray($r['when'] ?? []), array_map(strval(...), $r['projects'] ?? [])),
                $data['splits'] ?? [],
            )),
            requiredFiles: array_values(array_map(strval(...), $data['required_files'] ?? [])),
            templateLocation: $dir.'/template',
            nameOption: isset($data['display_name']['by_option']) ? (string) $data['display_name']['by_option'] : null,
            namesByChoice: array_map(strval(...), $data['display_name']['names'] ?? []),
        );
    }
}
