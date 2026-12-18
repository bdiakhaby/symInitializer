<?php

declare(strict_types=1);

namespace App\Generation\Infrastructure\FileSystem;

use App\Generation\Application\Port\ProjectWriter;
use App\Generation\Domain\Exception\UnsafePath;
use App\Generation\Domain\Model\FileTree;
use Symfony\Component\Filesystem\Filesystem;

final readonly class FilesystemProjectWriter implements ProjectWriter
{
    public function __construct(private Filesystem $filesystem = new Filesystem())
    {
    }

    public function write(FileTree $tree, string $directory): void
    {
        if (file_exists($directory)) {
            throw new UnsafePath(\sprintf('Le répertoire cible existe déjà : %s', basename($directory)));
        }
        $this->filesystem->mkdir($directory, 0o755);
        $root = realpath($directory);
        if (false === $root) {
            throw new UnsafePath('Répertoire cible inaccessible.');
        }
        foreach ($tree->all() as $path => $file) {
            $target = $root.'/'.$path;
            $parent = \dirname($target);
            $this->filesystem->mkdir($parent, 0o755);
            $resolvedParent = realpath($parent);
            if (false === $resolvedParent || !str_starts_with($resolvedParent.'/', $root.'/')) {
                throw new UnsafePath('Écriture hors du répertoire du projet refusée : '.$path);
            }
            $this->filesystem->dumpFile($target, $file->content);
            $this->filesystem->chmod($target, $file->executable ? 0o755 : 0o644);
        }
    }
}
