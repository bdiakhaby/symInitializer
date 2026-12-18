<?php

declare(strict_types=1);

namespace App\Tests\Integration\Generation;

use App\Generation\Domain\Exception\ForbiddenBranchPublication;
use App\Generation\Domain\Exception\RemoteOperationFailed;
use App\Generation\Infrastructure\Git\ProcessGitRepository;
use App\Tests\Support\TemporaryDirectory;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Adaptateur git réel contre un dépôt distant local (file://) : AC-11 à AC-15, AC-18.
 * Aucun réseau : le « distant » est un dépôt nu temporaire.
 */
final class ProcessGitRepositoryTest extends TestCase
{
    use TemporaryDirectory;

    private ProcessGitRepository $git;

    protected function setUp(): void
    {
        $this->git = new ProcessGitRepository(allowFileRemotes: true);
    }

    protected function tearDown(): void
    {
        $this->removeTemporaryDirectories();
    }

    public function testInitializeCreatesMasterAndDevelopWithAReproducibleCommit(): void
    {
        $date = new DateTimeImmutable('2026-12-17T00:00:00+00:00');
        $first = $this->project();
        $second = $this->project();

        $commitA = $this->git->initialize($first, 'chore: init', $date);
        $commitB = $this->git->initialize($second, 'chore: init', $date);

        self::assertSame($commitA, $commitB, 'Même contenu et même date : même commit (AC-18).');
        self::assertSame(['develop', 'master'], $this->sorted($this->git->branches($first)));
        self::assertTrue($this->git->isClean($first));
        self::assertSame('', trim(self::git($first, ['config', 'core.hooksPath'])[1]), 'Sans dossier .githooks, aucun hooksPath.');
        self::assertSame('nothing', trim(self::git($first, ['config', 'push.default'])[1]));
        self::assertSame('', trim(self::git($first, ['config', '--local', '--get', 'user.email'])[1]), 'Aucune identité laissée dans le dépôt.');
    }

    public function testPushPublishesOnlyMasterAndDevelop(): void
    {
        $project = $this->project();
        $remote = $this->bareRemote();
        $this->git->initialize($project, 'chore: init', new DateTimeImmutable('2026-01-01'));
        $this->git->configureRemote($project, 'file://'.$remote);

        $this->git->push($project, ['master', 'develop'], null);

        self::assertSame(['develop', 'master'], $this->sorted($this->git->branches($remote)));
    }

    public function testPushOfAnotherBranchIsRefusedBeforeCallingGit(): void
    {
        $project = $this->project();
        $remote = $this->bareRemote();
        $this->git->initialize($project, 'chore: init', new DateTimeImmutable('2026-01-01'));
        $this->git->configureRemote($project, 'file://'.$remote);
        self::git($project, ['branch', 'feature/x']);

        try {
            $this->git->push($project, ['master', 'feature/x'], null);
            self::fail('La publication de feature/x aurait dû être refusée.');
        } catch (ForbiddenBranchPublication) {
        }

        self::assertSame([], $this->git->branches($remote), 'Rien ne doit avoir été publié.');
    }

    public function testExistingDifferentHistoryIsNeverOverwritten(): void
    {
        $remote = $this->bareRemote();
        $other = $this->project();
        file_put_contents($other.'/autre.txt', 'autre historique');
        $this->git->initialize($other, 'chore: autre', new DateTimeImmutable('2025-01-01'));
        $this->git->configureRemote($other, 'file://'.$remote);
        $this->git->push($other, ['master'], null);
        $before = self::git($remote, ['rev-parse', 'master'])[1];

        $project = $this->project();
        $this->git->initialize($project, 'chore: init', new DateTimeImmutable('2026-01-01'));
        $this->git->configureRemote($project, 'file://'.$remote);

        try {
            $this->git->push($project, ['master', 'develop'], null);
            self::fail('Un historique distant différent ne doit pas être écrasé.');
        } catch (RemoteOperationFailed $e) {
            self::assertStringContainsString('ne rien écraser', $e->getMessage());
        }
        self::assertSame($before, self::git($remote, ['rev-parse', 'master'])[1]);
    }

    #[DataProvider('refusedUrls')]
    public function testUnsafeRemoteUrlsAreRefused(string $url): void
    {
        $project = $this->project();
        $this->git->initialize($project, 'chore: init', new DateTimeImmutable('2026-01-01'));

        $this->expectException(RemoteOperationFailed::class);
        $this->git->configureRemote($project, $url);
    }

    /** @return iterable<string, array{string}> */
    public static function refusedUrls(): iterable
    {
        yield 'identifiants dans l\'URL' => ['https://user:token@github.com/acme/x.git'];
        yield 'ssh' => ['git@github.com:acme/x.git'];
        yield 'option git' => ['--upload-pack=touch /tmp/x'];
        yield 'transport ext' => ['ext::sh -c touch% /tmp/x'];
        yield 'remontée' => ['https://github.com/acme/../x.git'];
        yield 'http en clair' => ['http://github.com/acme/x.git'];
    }

    public function testLocalFileRemotesAreRefusedOutsideTests(): void
    {
        $project = $this->project();
        $production = new ProcessGitRepository();
        $production->initialize($project, 'chore: init', new DateTimeImmutable('2026-01-01'));

        $this->expectException(RemoteOperationFailed::class);
        $production->configureRemote($project, 'file://'.$this->bareRemote());
    }

    public function testPrePushHookOfTheStarterRefusesOtherBranches(): void
    {
        $project = $this->project();
        $hooks = $project.'/.githooks';
        mkdir($hooks);
        copy(\dirname(__DIR__, 3).'/starters/symfony-twig/1.0.0/template/.githooks/pre-push', $hooks.'/pre-push');
        chmod($hooks.'/pre-push', 0o755);
        $remote = $this->bareRemote();
        $this->git->initialize($project, 'chore: init', new DateTimeImmutable('2026-01-01'));
        $this->git->configureRemote($project, 'file://'.$remote);
        self::assertSame('.githooks', trim(self::git($project, ['config', 'core.hooksPath'])[1]));

        // Le développeur travaille localement sur une branche de fonctionnalité : autorisé (AC-12).
        [$code] = self::git($project, ['switch', '-c', 'feature/login']);
        self::assertSame(0, $code);
        file_put_contents($project.'/login.txt', 'x');
        self::git($project, ['add', 'login.txt']);
        [$code] = self::git($project, ['commit', '-m', 'feat: login']);
        self::assertSame(0, $code, 'Commit local autorisé sur une branche de fonctionnalité.');

        // Publication de la branche de fonctionnalité : refusée par le hook (AC-13).
        [$code, $output] = self::git($project, ['push', 'origin', 'feature/login']);
        self::assertNotSame(0, $code);
        self::assertStringContainsString('feature/login', $output);
        self::assertSame([], $this->git->branches($remote));

        // Push par défaut sans refspec : la configuration ne publie que master et develop.
        self::git($project, ['switch', 'develop']);
        self::git($project, ['merge', '--no-ff', 'feature/login', '-m', 'merge: login']);
        [$code, $output] = self::git($project, ['push', 'origin']);
        self::assertSame(0, $code, $output);
        self::assertSame(['develop', 'master'], $this->sorted($this->git->branches($remote)), 'Seules develop et master sont publiées (AC-14).');

        // Suppression d'une branche protégée : refusée par le hook.
        [$code] = self::git($project, ['push', 'origin', ':master']);
        self::assertNotSame(0, $code);
        self::assertContains('master', $this->git->branches($remote));

        // Réécriture de l'historique (force push) : refusée par le hook.
        self::git($project, ['reset', '--hard', 'master']);
        [$code] = self::git($project, ['push', '--force', 'origin', 'develop']);
        self::assertNotSame(0, $code);

        self::assertFileExists($project.'/.git/symi/sync.log', 'Le hook journalise chaque tentative (AC-15).');
        self::assertStringContainsString('feature/login', (string) file_get_contents($project.'/.git/symi/sync.log'));
    }

    private function project(): string
    {
        $directory = $this->temporaryDirectory('symi-project');
        file_put_contents($directory.'/README.md', "# Projet\n");

        return $directory;
    }

    private function bareRemote(): string
    {
        $directory = $this->temporaryDirectory('symi-remote');
        self::git($directory, ['init', '--bare', '--quiet', '--initial-branch=master']);

        return $directory;
    }

    /**
     * @param list<string> $branches
     *
     * @return list<string>
     */
    private function sorted(array $branches): array
    {
        sort($branches);

        return $branches;
    }
}
