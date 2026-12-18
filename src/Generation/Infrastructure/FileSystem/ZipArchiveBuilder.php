<?php

declare(strict_types=1);

namespace App\Generation\Infrastructure\FileSystem;

use App\Generation\Application\Port\ArchiveBuilder;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use ZipArchive;

final class ZipArchiveBuilder implements ArchiveBuilder
{
    public function zip(string $sourceDirectory, string $archivePath, string $rootName): void
    {
        $zip = new ZipArchive();
        if (true !== $zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE)) {
            throw new RuntimeException('Création de l\'archive impossible.');
        }
        $root = rtrim($sourceDirectory, '/');
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );
        $entries = [];
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            $entries[substr($file->getPathname(), \strlen($root) + 1)] = $file;
        }
        ksort($entries, \SORT_STRING);
        foreach ($entries as $relative => $file) {
            $name = $rootName.'/'.$relative;
            if ($file->isLink()) {
                continue;
            }
            if ($file->isDir()) {
                $zip->addEmptyDir($name);
                continue;
            }
            $zip->addFile($file->getPathname(), $name);
            $zip->setExternalAttributesName($name, ZipArchive::OPSYS_UNIX, (0o100000 | ($file->getPerms() & 0o777)) << 16);
        }
        if (!$zip->close()) {
            throw new RuntimeException('Écriture de l\'archive impossible.');
        }
    }
}
