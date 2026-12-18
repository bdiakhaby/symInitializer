<?php

declare(strict_types=1);

namespace App\Generation\Domain\Model;

use App\Generation\Domain\Exception\UnsafePath;

/**
 * Arborescence de fichiers indexée par chemin relatif normalisé.
 * Tout chemin est validé : ni absolu, ni « .. », ni caractère de contrôle (cahier des charges §10).
 */
final class FileTree
{
    /** @var array<string, FileEntry> */
    private array $files = [];

    public function add(string $path, FileEntry $entry): void
    {
        $this->files[self::normalize($path)] = $entry;
    }

    public function remove(string $path): void
    {
        unset($this->files[$path]);
    }

    public function has(string $path): bool
    {
        return isset($this->files[$path]);
    }

    public function get(string $path): FileEntry
    {
        return $this->files[$path] ?? throw new UnsafePath(\sprintf('Fichier absent : %s', $path));
    }

    /**
     * @return array<string, FileEntry> triés par chemin (déterminisme)
     */
    public function all(): array
    {
        $files = $this->files;
        ksort($files, \SORT_STRING);

        return $files;
    }

    public function count(): int
    {
        return \count($this->files);
    }

    public function totalSize(): int
    {
        return array_sum(array_map(static fn (FileEntry $f): int => \strlen($f->content), $this->files));
    }

    /**
     * Empreinte stable : SHA-256 des chemins, contenus et bits d'exécution, triés.
     */
    public function fingerprint(): string
    {
        $context = hash_init('sha256');
        foreach ($this->all() as $path => $file) {
            hash_update($context, $path."\0".($file->executable ? '755' : '644')."\0".hash('sha256', $file->content)."\n");
        }

        return hash_final($context);
    }

    public static function normalize(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        if ('' === $path || str_starts_with($path, '/') || preg_match('/[\x00-\x1F\x7F]/', $path) || preg_match('/^[A-Za-z]:/', $path)) {
            throw new UnsafePath(\sprintf('Chemin refusé : « %s ».', $path));
        }
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ('' === $segment || '.' === $segment) {
                continue;
            }
            if ('..' === $segment) {
                throw new UnsafePath(\sprintf('Chemin refusé (remontée de répertoire) : « %s ».', $path));
            }
            $segments[] = $segment;
        }
        if ([] === $segments) {
            throw new UnsafePath('Chemin vide refusé.');
        }

        return implode('/', $segments);
    }
}
