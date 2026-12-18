<?php

declare(strict_types=1);

namespace App\Tests\Unit\Generation;

use App\Generation\Domain\Exception\UnsafePath;
use App\Generation\Domain\Model\FileEntry;
use App\Generation\Domain\Model\FileTree;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FileTreeTest extends TestCase
{
    public function testFingerprintDoesNotDependOnInsertionOrder(): void
    {
        $a = new FileTree();
        $a->add('b.txt', new FileEntry('b.txt', 'B', false));
        $a->add('a.txt', new FileEntry('a.txt', 'A', true));

        $b = new FileTree();
        $b->add('a.txt', new FileEntry('a.txt', 'A', true));
        $b->add('b.txt', new FileEntry('b.txt', 'B', false));

        self::assertSame($a->fingerprint(), $b->fingerprint());
        self::assertSame(['a.txt', 'b.txt'], array_keys($a->all()));
    }

    public function testFingerprintChangesWithContentOrMode(): void
    {
        $base = new FileTree();
        $base->add('bin/run', new FileEntry('bin/run', 'x', false));
        $executable = new FileTree();
        $executable->add('bin/run', new FileEntry('bin/run', 'x', true));
        $content = new FileTree();
        $content->add('bin/run', new FileEntry('bin/run', 'y', false));

        self::assertNotSame($base->fingerprint(), $executable->fingerprint());
        self::assertNotSame($base->fingerprint(), $content->fingerprint());
    }

    public function testCountAndSize(): void
    {
        $tree = new FileTree();
        $tree->add('a', new FileEntry('a', 'abc', false));
        $tree->add('b/c', new FileEntry('b/c', 'de', false));
        $tree->remove('a');

        self::assertSame(1, $tree->count());
        self::assertSame(2, $tree->totalSize());
        self::assertFalse($tree->has('a'));
        self::assertTrue($tree->has('b/c'));
    }

    #[DataProvider('unsafePaths')]
    public function testUnsafePathsAreRejected(string $path): void
    {
        $this->expectException(UnsafePath::class);
        FileTree::normalize($path);
    }

    /** @return iterable<string, array{string}> */
    public static function unsafePaths(): iterable
    {
        yield 'remontée' => ['../etc/passwd'];
        yield 'remontée interne' => ['src/../../x'];
        yield 'absolu' => ['/etc/passwd'];
        yield 'vide' => [''];
        yield 'octet nul' => ["a\0b"];
        yield 'lecteur Windows' => ['C:/x'];
    }

    public function testPathsAreNormalized(): void
    {
        self::assertSame('src/Kernel.php', FileTree::normalize('./src//Kernel.php'));
        self::assertSame('a/b', FileTree::normalize('a\\b'));
    }
}
