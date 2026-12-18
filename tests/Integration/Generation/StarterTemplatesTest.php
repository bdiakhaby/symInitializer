<?php

declare(strict_types=1);

namespace App\Tests\Integration\Generation;

use App\Catalog\Domain\Model\StarterVersion;
use App\Catalog\Domain\Port\StarterCatalog;
use App\Generation\Application\Engine\ProjectGenerator;
use App\Generation\Application\Engine\ReadmeConformity;
use App\Generation\Domain\Model\CommitMode;
use App\Generation\Domain\Model\GenerationRequest;
use App\Generation\Domain\Model\ProjectSettings;
use App\Tests\Support\TemporaryDirectory;
use FilesystemIterator;
use PHPUnit\Framework\Attributes\DataProvider;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Génère réellement chaque starter publié (catalogue, bac à sable Twig, contrôles de cohérence et git réels)
 * pour chaque valeur de chaque option, et pour toutes les combinaisons des options structurantes
 * (frontend × organisation des dépôts) : un gabarit qui ne se rend pas fait échouer la CI.
 */
final class StarterTemplatesTest extends KernelTestCase
{
    use TemporaryDirectory;

    /** Options dont toutes les combinaisons sont générées. */
    private const array CROSSED = ['frontend', 'layout', 'containerization', 'ci'];

    protected function tearDown(): void
    {
        $this->removeTemporaryDirectories();
        parent::tearDown();
    }

    /**
     * @return iterable<string, array{string, string, array<string, string>}>
     */
    public static function variants(): iterable
    {
        self::bootKernel();
        $catalog = static::getContainer()->get(StarterCatalog::class);
        foreach ($catalog->all() as $starter) {
            foreach ($starter->maintainedVersions() as $version) {
                $seen = [];
                foreach (self::combinations($version) as $options) {
                    $key = $version->starterId.'@'.$version->version.' '.http_build_query($options, '', ',');
                    if (!isset($seen[$key])) {
                        $seen[$key] = true;
                        yield $key => [$version->starterId, $version->version, $options];
                    }
                }
            }
        }
        self::ensureKernelShutdown();
    }

    /**
     * @param array<string, string> $options
     */
    #[DataProvider('variants')]
    public function testEveryTemplateRendersAndTheProjectIsConsistent(string $starterId, string $version, array $options): void
    {
        $container = static::getContainer();
        $starter = $container->get(StarterCatalog::class)->get($starterId)->version($version);
        $request = new GenerationRequest($starterId, $version, new ProjectSettings('mon-projet', 'Projet de test', 'acme', 'mon-projet'), $starter->resolveOptions($options), CommitMode::LocalOnly);

        $outcome = $container->get(ProjectGenerator::class)->generate($starter, $request, $this->temporaryDirectory());

        self::assertNotEmpty($outcome->projects);
        $reference = (string) file_get_contents(\dirname(__DIR__, 3).'/starters/_shared/README_template_projet.md');
        foreach ($outcome->projects as $project) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($project->directory, FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if (str_contains($file->getPathname(), '/.git/')) {
                    continue;
                }
                self::assertStringEndsNotWith('.tpl', $file->getFilename(), 'Gabarit non rendu : '.$file->getPathname());
            }
            self::assertFileExists($project->directory.'/README.md');
            self::assertFileDoesNotExist($project->directory.'/starters/_shared/README_template_projet.md');
            foreach (self::readmes($project->directory) as $readme) {
                self::assertSame([], ReadmeConformity::problems((string) file_get_contents($readme), $reference), $readme);
            }
        }
        // Starter API : un README par partie ; en monodépôt, plus un README racine qui les relie.
        if ('symfony-api-spa' === $starterId) {
            if ('separate' === $request->options['layout']) {
                foreach ($outcome->projects as $project) {
                    self::assertSame([$project->directory.'/README.md'], self::readmes($project->directory));
                    self::assertStringContainsString('**Projet associé :**', (string) file_get_contents($project->directory.'/README.md'));
                }
            } else {
                $root = $outcome->projects[0]->directory;
                self::assertSame([$root.'/README.md', $root.'/backend/README.md', $root.'/frontend/README.md'], self::readmes($root));
                self::assertStringContainsString('(backend/README.md)', (string) file_get_contents($root.'/README.md'));
            }
        }
    }

    /**
     * @return list<string> README.md du projet (hors dépôt Git), triés
     */
    private static function readmes(string $directory): array
    {
        $found = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ('README.md' === $file->getFilename() && !str_contains($file->getPathname(), '/.git/')) {
                $found[] = $file->getPathname();
            }
        }
        sort($found);

        return $found;
    }

    /**
     * Valeurs par défaut, puis chaque valeur de chaque option, puis le produit cartésien des options structurantes.
     *
     * @return iterable<array<string, string>>
     */
    private static function combinations(StarterVersion $version): iterable
    {
        yield [];
        foreach ($version->options as $key => $option) {
            foreach (array_keys($option->choices) as $value) {
                yield [$key => (string) $value];
            }
        }
        $crossed = [[]];
        foreach (array_intersect_key($version->options, array_flip(self::CROSSED)) as $key => $option) {
            $next = [];
            foreach ($crossed as $partial) {
                foreach (array_keys($option->choices) as $value) {
                    $next[] = $partial + [$key => (string) $value];
                }
            }
            $crossed = $next;
        }
        yield from $crossed;
    }
}
