<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Symfony\Component\Filesystem\Filesystem;

/**
 * Répertoires temporaires isolés pour les tests touchant au disque et à git.
 */
trait TemporaryDirectory
{
    /** @var list<string> */
    private array $temporaryDirectories = [];

    protected function temporaryDirectory(string $prefix = 'symi-test'): string
    {
        $directory = sys_get_temp_dir().'/'.$prefix.'-'.bin2hex(random_bytes(6));
        (new Filesystem())->mkdir($directory, 0o700);
        $this->temporaryDirectories[] = $directory;

        return $directory;
    }

    protected function removeTemporaryDirectories(): void
    {
        (new Filesystem())->remove($this->temporaryDirectories);
        $this->temporaryDirectories = [];
    }

    /**
     * Exécute git dans un environnement neutre (sans configuration globale de l'utilisateur).
     *
     * @param list<string> $arguments
     *
     * @return array{int, string}
     */
    protected static function git(string $directory, array $arguments): array
    {
        $process = new \Symfony\Component\Process\Process(['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.invalid', ...$arguments], $directory, [
            'GIT_CONFIG_GLOBAL' => '/dev/null',
            'GIT_CONFIG_NOSYSTEM' => '1',
            'GIT_TERMINAL_PROMPT' => '0',
            'HOME' => $directory,
        ]);
        $process->run();

        return [(int) $process->getExitCode(), $process->getOutput().$process->getErrorOutput()];
    }
}
