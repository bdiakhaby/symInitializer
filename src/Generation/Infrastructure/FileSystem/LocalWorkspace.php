<?php

declare(strict_types=1);

namespace App\Generation\Infrastructure\FileSystem;

use App\Generation\Application\Port\Workspace;
use App\Generation\Domain\Exception\UnsafePath;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Un répertoire 0700 par génération : var/generation/<uuid>/ (ADR-0006).
 */
final readonly class LocalWorkspace implements Workspace
{
    public function __construct(
        #[Autowire('%symi.workspace_dir%')] private string $baseDirectory,
        private Filesystem $filesystem = new Filesystem(),
    ) {
    }

    public function prepare(string $generationId): string
    {
        $directory = $this->directory($generationId);
        $this->filesystem->remove($directory);
        $this->filesystem->mkdir($directory, 0o700);
        $this->filesystem->chmod($directory, 0o700);

        return $directory;
    }

    public function archivePath(string $generationId, string $projectName): string
    {
        if (!preg_match('/^[a-z0-9][a-z0-9-]{0,100}$/', $projectName)) {
            throw new UnsafePath('Nom d\'archive invalide.');
        }

        return $this->directory($generationId).'/'.$projectName.'.zip';
    }

    public function remove(string $generationId): void
    {
        $this->filesystem->remove($this->directory($generationId));
    }

    private function directory(string $generationId): string
    {
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $generationId)) {
            throw new UnsafePath('Identifiant de génération invalide.');
        }

        return rtrim($this->baseDirectory, '/').'/'.$generationId;
    }
}
