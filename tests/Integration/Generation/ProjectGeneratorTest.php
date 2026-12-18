<?php

declare(strict_types=1);

namespace App\Tests\Integration\Generation;

use App\Catalog\Domain\Model\StarterVersion;
use App\Catalog\Infrastructure\Yaml\YamlStarterCatalog;
use App\Generation\Application\Engine\ProjectGenerator;
use App\Generation\Application\Engine\StepFailed;
use App\Generation\Application\Port\ReadmeTemplateProvider;
use App\Generation\Domain\Model\CommitMode;
use App\Generation\Domain\Model\GenerationRequest;
use App\Generation\Domain\Model\ProjectSettings;
use App\Generation\Domain\Model\Step;
use App\Generation\Infrastructure\FileSystem\FilesystemProjectWriter;
use App\Generation\Infrastructure\Git\ProcessGitRepository;
use App\Generation\Infrastructure\Template\CompositeSyntaxChecker;
use App\Generation\Infrastructure\Template\LocalDirectoryTemplateSource;
use App\Generation\Infrastructure\Template\SandboxedTwigRenderer;
use App\Tests\Support\TemporaryDirectory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Moteur de génération avec les adaptateurs réels (disque, Twig, git) sur un starter de test.
 */
final class ProjectGeneratorTest extends TestCase
{
    use TemporaryDirectory;

    protected function tearDown(): void
    {
        $this->removeTemporaryDirectories();
    }

    public function testGeneratesAConsistentRepository(): void
    {
        $output = $this->temporaryDirectory();
        $outcome = $this->generator()->generate($this->starter(), $this->request(['database' => 'mysql']), $output);

        self::assertCount(1, $outcome->projects);
        $project = $outcome->projects[0];
        self::assertSame($output.'/mon-depot', $project->directory);
        self::assertStringEqualsFile($project->directory.'/README.md', "# Mon projet — mysql\n");
        self::assertJsonStringEqualsJsonFile($project->directory.'/composer.json', '{"name": "acme/mon-projet"}');
        self::assertFileDoesNotExist($project->directory.'/README.md.tpl', 'Les gabarits .tpl sont rendus puis renommés.');
        self::assertFileExists($project->directory.'/mon-projet/notes.txt', 'Jeton de chemin __project_name__ remplacé.');
        self::assertFileExists($project->directory.'/config/doctrine/mapping.yaml');
        self::assertTrue(is_executable($project->directory.'/bin/run'), 'Bit exécutable conservé.');
        self::assertNotEmpty($outcome->warnings, 'Sans modèle README de référence, un avertissement est émis.');
    }

    public function testOptionsRemoveAndMoveFiles(): void
    {
        $output = $this->temporaryDirectory();
        $project = $this->generator()->generate($this->starter(), $this->request(['database' => 'none', 'orm' => 'none']), $output)->projects[0];

        self::assertDirectoryDoesNotExist($project->directory.'/config/doctrine', 'Fichiers conditionnés à une option non retenue retirés.');
        self::assertFileExists($project->directory.'/lib/MonProjet.php', 'Déplacement conditionnel appliqué.');
        self::assertFileDoesNotExist($project->directory.'/src/Lib.php');
    }

    public function testGenerationIsReproducible(): void
    {
        $first = $this->generator()->generate($this->starter(), $this->request([]), $this->temporaryDirectory())->projects[0];
        $second = $this->generator()->generate($this->starter(), $this->request([]), $this->temporaryDirectory())->projects[0];

        self::assertSame($first->fingerprint, $second->fingerprint);
        self::assertSame($first->commit, $second->commit, 'Même starter, mêmes paramètres : même commit (AC-18).');
    }

    public function testTheStarterReadmeIsRenderedAndTheReferenceModelIsNotCopied(): void
    {
        $outcome = $this->generator("# Modèle de README\n")->generate($this->starter(), $this->request([]), $this->temporaryDirectory());
        $project = $outcome->projects[0];

        self::assertStringStartsWith('# Mon projet', (string) file_get_contents($project->directory.'/README.md'));
        self::assertFileDoesNotExist($project->directory.'/docs/README_template_projet.md', 'Le modèle de référence n\'est pas livré.');
        self::assertSame([], $outcome->warnings);
    }

    public function testAReadmeMissingAReferenceSectionOrKeepingAPlaceholderBlocksGeneration(): void
    {
        $starterDir = $this->temporaryDirectory('symi-starter');
        (new Filesystem())->mirror(\dirname(__DIR__, 2).'/Fixtures/starters', $starterDir);
        file_put_contents($starterDir.'/demo/1.1.0/template/README.md.tpl', "# [[ project.title ]]\n\n## 1. Présentation\n\n\\[Contexte du projet\\]\n");
        $starter = (new YamlStarterCatalog($starterDir))->get('demo')->version('1.1.0');

        try {
            $this->generator("# Modèle\n\n## 1. Présentation\n\n## 2. Démarrage rapide\n")->generate($starter, $this->request([]), $this->temporaryDirectory());
            self::fail('Un README incomplet aurait dû bloquer la génération.');
        } catch (StepFailed $e) {
            self::assertSame(Step::VerifyConsistency, $e->step);
            self::assertStringContainsString('indication entre crochets', $e->getMessage());
            self::assertStringContainsString('rubrique du modèle absente « ## 2. Démarrage rapide »', $e->getMessage());
        }
    }

    public function testASecretInTheTemplateBlocksGenerationBeforeAnythingIsWritten(): void
    {
        $starterDir = $this->temporaryDirectory('symi-starter');
        (new Filesystem())->mirror(\dirname(__DIR__, 2).'/Fixtures/starters', $starterDir);
        file_put_contents($starterDir.'/demo/1.1.0/template/.env', 'GITHUB_TOKEN=ghp_'.str_repeat('a', 36)."\n");
        $starter = (new YamlStarterCatalog($starterDir))->get('demo')->version('1.1.0');
        $output = $this->temporaryDirectory();

        try {
            $this->generator()->generate($starter, $this->request([]), $output);
            self::fail('Un secret aurait dû bloquer la génération.');
        } catch (StepFailed $e) {
            self::assertSame(Step::VerifyConsistency, $e->step);
            self::assertStringContainsString('secret potentiel', $e->getMessage());
        }
        self::assertDirectoryDoesNotExist($output.'/mon-depot');
    }

    public function testInvalidRenderedSyntaxIsDetected(): void
    {
        $starterDir = $this->temporaryDirectory('symi-starter');
        (new Filesystem())->mirror(\dirname(__DIR__, 2).'/Fixtures/starters', $starterDir);
        file_put_contents($starterDir.'/demo/1.1.0/template/config/broken.yaml', "a: [\n");
        $starter = (new YamlStarterCatalog($starterDir))->get('demo')->version('1.1.0');

        $this->expectException(StepFailed::class);
        $this->generator()->generate($starter, $this->request([]), $this->temporaryDirectory());
    }

    public function testRealSymfonyTwigStarterGenerates(): void
    {
        $starter = (new YamlStarterCatalog(\dirname(__DIR__, 3).'/starters'))->get('symfony-twig')->latest();
        $request = new GenerationRequest('symfony-twig', $starter->version, new ProjectSettings('demo-app', 'Démo', 'acme', 'demo-app'), $starter->resolveOptions([]), CommitMode::LocalOnly);

        $project = $this->generator()->generate($starter, $request, $this->temporaryDirectory())->projects[0];

        foreach (['composer.json', '.githooks/pre-push', 'bin/git-setup', 'compose.yaml', 'Dockerfile', '.github/workflows/ci.yml', '.gitlab-ci.yml', 'phpstan.dist.neon'] as $file) {
            self::assertFileExists($project->directory.'/'.$file);
        }
        $composer = json_decode((string) file_get_contents($project->directory.'/composer.json'), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($composer);
        self::assertSame('acme/demo-app', $composer['name']);
    }

    private function generator(?string $readme = null): ProjectGenerator
    {
        return new ProjectGenerator(
            new LocalDirectoryTemplateSource(),
            new SandboxedTwigRenderer(),
            new FilesystemProjectWriter(),
            new CompositeSyntaxChecker(),
            new ProcessGitRepository(),
            new readonly class($readme) implements ReadmeTemplateProvider {
                public function __construct(private ?string $readme)
                {
                }

                public function content(): ?string
                {
                    return $this->readme;
                }
            },
        );
    }

    private function starter(): StarterVersion
    {
        return (new YamlStarterCatalog(\dirname(__DIR__, 2).'/Fixtures/starters'))->get('demo')->version('1.1.0');
    }

    /**
     * @param array<string, string> $options
     */
    private function request(array $options): GenerationRequest
    {
        $starter = $this->starter();

        return new GenerationRequest('demo', '1.1.0', new ProjectSettings('mon-projet', 'Démo', 'acme', 'mon-depot'), $starter->resolveOptions($options), CommitMode::LocalOnly);
    }
}
