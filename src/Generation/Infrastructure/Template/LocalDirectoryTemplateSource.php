<?php

declare(strict_types=1);

namespace App\Generation\Infrastructure\Template;

use App\Generation\Application\Port\TemplateSource;
use App\Generation\Domain\Exception\UnsafePath;
use App\Generation\Domain\Model\FileEntry;
use App\Generation\Domain\Model\FileTree;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Lit un template depuis un répertoire local (starters/<id>/<version>/template).
 * Les liens symboliques sont refusés : ils pourraient pointer hors du template.
 */
final class LocalDirectoryTemplateSource implements TemplateSource
{
    /** Fichiers parasites des systèmes d'exploitation, jamais copiés. */
    private const array IGNORED = ['.DS_Store', 'Thumbs.db', 'desktop.ini'];

    public function load(string $location, int $maxFiles, int $maxBytes): FileTree
    {
        $root = realpath($location);
        if (false === $root || !is_dir($root)) {
            throw new UnsafePath(\sprintf('Template introuvable : %s', basename($location)));
        }

        $tree = new FileTree();
        $bytes = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS | FilesystemIterator::CURRENT_AS_FILEINFO),
            RecursiveIteratorIterator::SELF_FIRST,
        );
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->isLink()) {
                throw new UnsafePath(\sprintf('Lien symbolique refusé dans le template : %s', substr($file->getPathname(), \strlen($root) + 1)));
            }
            if ($file->isDir() || \in_array($file->getFilename(), self::IGNORED, true)) {
                continue;
            }
            $relative = substr($file->getPathname(), \strlen($root) + 1);
            if ($tree->count() >= $maxFiles) {
                throw new UnsafePath(\sprintf('Template trop volumineux (plus de %d fichiers).', $maxFiles));
            }
            $bytes += $file->getSize();
            if ($bytes > $maxBytes) {
                throw new UnsafePath(\sprintf('Template trop volumineux (plus de %d octets).', $maxBytes));
            }
            $content = file_get_contents($file->getPathname());
            if (false === $content) {
                throw new UnsafePath('Lecture impossible : '.$relative);
            }
            $tree->add($relative, new FileEntry($relative, $content, $file->isExecutable()));
        }

        return $tree;
    }
}
