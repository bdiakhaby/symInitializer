<?php

declare(strict_types=1);

namespace App\Generation\Infrastructure\Git;

use App\Generation\Application\Port\GitCredentials;
use App\Generation\Application\Port\GitRepository;
use App\Generation\Domain\Exception\RemoteOperationFailed;
use App\Generation\Domain\Exception\UnsafePath;
use App\Generation\Domain\Model\BranchPublicationPolicy;
use App\Shared\Infrastructure\Logging\SecretMaskingProcessor;
use DateTimeImmutable;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/**
 * Adaptateur git en ligne de commande (ADR-0006, ADR-0008) :
 * - arguments passés en tableau, jamais via un shell ;
 * - configuration système/globale ignorée, aucun prompt, aucun helper d'identifiants ;
 * - aucun hook du template exécuté (core.hooksPath=/dev/null pendant nos commandes) ;
 * - jamais de --force : un rejet non fast-forward remonte comme une erreur.
 */
final readonly class ProcessGitRepository implements GitRepository
{
    public const string AUTHOR_NAME = 'symInitializer';
    public const string AUTHOR_EMAIL = 'generator@syminitializer.invalid';

    public function __construct(
        #[Autowire('%symi.git_binary%')] private string $gitBinary = 'git',
        #[Autowire('%symi.git_timeout%')] private int $timeout = 120,
        // Dépôts distants locaux (file://) : réservés aux tests, jamais en production.
        #[Autowire('%symi.git_allow_file_remotes%')] private bool $allowFileRemotes = false,
    ) {
    }

    public function initialize(string $directory, string $message, DateTimeImmutable $date): string
    {
        $this->assertDirectory($directory);
        $dateString = $date->format(\DATE_ATOM);
        $env = ['GIT_AUTHOR_DATE' => $dateString, 'GIT_COMMITTER_DATE' => $dateString];

        $this->git($directory, ['init', '--quiet', '--initial-branch=master']);
        $this->git($directory, ['config', 'user.name', self::AUTHOR_NAME]);
        $this->git($directory, ['config', 'user.email', self::AUTHOR_EMAIL]);
        $this->git($directory, ['config', 'core.autocrlf', 'false']);
        $this->git($directory, ['config', 'push.default', 'nothing']);
        $this->git($directory, ['add', '--all']);
        $this->git($directory, ['commit', '--quiet', '--no-verify', '--message', $message], $env);
        $this->git($directory, ['branch', 'develop']);
        if (is_dir($directory.'/.githooks')) {
            $this->git($directory, ['config', 'core.hooksPath', '.githooks']);
        }
        $this->git($directory, ['config', '--unset', 'user.name']);
        $this->git($directory, ['config', '--unset', 'user.email']);

        return trim($this->git($directory, ['rev-parse', 'HEAD']));
    }

    public function configureRemote(string $directory, string $url): void
    {
        $this->assertDirectory($directory);
        $isFile = str_starts_with($url, 'file:///');
        if (($isFile && !$this->allowFileRemotes) || !preg_match('#^(https://[A-Za-z0-9.-]+(:\d+)?/|file:///)[A-Za-z0-9._~/-]+$#', $url) || str_contains($url, '..') || str_contains($url, '@')) {
            throw new RemoteOperationFailed('URL de dépôt distant refusée.');
        }
        $this->git($directory, ['remote', 'add', 'origin', $url]);
        foreach (BranchPublicationPolicy::PUBLISHABLE_BRANCHES as $branch) {
            $this->git($directory, ['config', '--add', 'remote.origin.push', 'refs/heads/'.$branch.':refs/heads/'.$branch]);
        }
    }

    public function push(string $directory, array $branches, ?GitCredentials $credentials): void
    {
        $this->assertDirectory($directory);
        $refspecs = [];
        foreach ($branches as $branch) {
            BranchPublicationPolicy::assertPublishable($branch);
            $refspecs[] = 'refs/heads/'.$branch.':refs/heads/'.$branch;
        }

        $env = [];
        $askPass = null;
        if (null !== $credentials) {
            $askPass = tempnam(sys_get_temp_dir(), 'symi-askpass-');
            if (false === $askPass) {
                throw new RemoteOperationFailed('Préparation de l\'authentification impossible.');
            }
            file_put_contents($askPass, "#!/bin/sh\ncase \"\$1\" in\n  Username*) printf '%s\\n' \"\$SYMI_GIT_USERNAME\" ;;\n  *) printf '%s\\n' \"\$SYMI_GIT_TOKEN\" ;;\nesac\n");
            chmod($askPass, 0o700);
            $env = ['GIT_ASKPASS' => $askPass, 'SYMI_GIT_USERNAME' => $credentials->username, 'SYMI_GIT_TOKEN' => $credentials->token];
        }

        try {
            $this->git($directory, ['push', '--porcelain', '--no-verify', 'origin', ...$refspecs], $env);
        } catch (RuntimeException $e) {
            $reason = str_contains($e->getMessage(), 'non-fast-forward') || str_contains($e->getMessage(), '[rejected]')
                ? 'Le dépôt distant contient déjà un historique différent : publication refusée pour ne rien écraser.'
                : 'Échec de la publication : '.$e->getMessage();

            throw new RemoteOperationFailed($reason, 0, $e);
        } finally {
            if (null !== $askPass) {
                (new Filesystem())->remove($askPass);
            }
        }
    }

    public function branches(string $directory): array
    {
        $output = trim($this->git($directory, ['for-each-ref', '--format=%(refname:short)', 'refs/heads/']));

        return '' === $output ? [] : explode("\n", $output);
    }

    public function isClean(string $directory): bool
    {
        return '' === trim($this->git($directory, ['status', '--porcelain']));
    }

    /**
     * @param list<string>          $arguments
     * @param array<string, string> $env
     */
    private function git(string $directory, array $arguments, array $env = []): string
    {
        $process = new Process(
            [
                $this->gitBinary,
                '-c', 'core.hooksPath=/dev/null',
                '-c', 'credential.helper=',
                '-c', 'commit.gpgsign=false',
                // Aucune maintenance en arrière-plan : le dépôt doit être stable avant l'archivage.
                '-c', 'gc.auto=0',
                '-c', 'maintenance.auto=false',
                '-c', 'protocol.file.allow='.($this->allowFileRemotes ? 'always' : 'never'),
                ...$arguments,
            ],
            $directory,
            $env + [
                'GIT_CONFIG_NOSYSTEM' => '1',
                'GIT_CONFIG_GLOBAL' => '/dev/null',
                'GIT_TERMINAL_PROMPT' => '0',
                'LC_ALL' => 'C',
                'HOME' => $directory,
            ],
            timeout: $this->timeout,
        );
        // Le runtime Symfony en mode debug fixe umask(0000) : on impose des permissions saines.
        $previousUmask = umask(0o022);
        try {
            $process->run();
        } finally {
            umask($previousUmask);
        }
        if (!$process->isSuccessful()) {
            throw new RuntimeException(SecretMaskingProcessor::mask(trim($process->getErrorOutput()."\n".$process->getOutput())));
        }

        return $process->getOutput();
    }

    private function assertDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            throw new UnsafePath('Répertoire de projet introuvable.');
        }
    }
}
