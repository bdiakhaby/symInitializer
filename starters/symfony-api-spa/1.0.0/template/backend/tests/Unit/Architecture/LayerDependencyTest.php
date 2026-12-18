<?php

declare(strict_types=1);

namespace App\Tests\Unit\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Garde-fou de l'architecture hexagonale : vérifie les règles de dépendance entre couches
 * pour tous les modules de src/ (y compris ceux que vous ajouterez).
 *
 *   Presentation → Application → Domain ← Infrastructure
 */
final class LayerDependencyTest extends TestCase
{
    /**
     * Espaces de noms interdits, par couche.
     */
    private const array FORBIDDEN = [
        'Domain' => ['Symfony\\', 'Doctrine\\', 'Twig\\', 'App\\*\\Application\\', 'App\\*\\Infrastructure\\', 'App\\*\\Presentation\\'],
        'Application' => ['App\\*\\Infrastructure\\', 'App\\*\\Presentation\\'],
        'Infrastructure' => ['App\\*\\Presentation\\'],
    ];

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function phpFiles(): iterable
    {
        $src = \dirname(__DIR__, 3).'/src';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ('php' !== $file->getExtension()) {
                continue;
            }
            $relative = substr($file->getPathname(), \strlen($src) + 1);
            $layer = explode('/', $relative)[1] ?? '';
            if (isset(self::FORBIDDEN[$layer])) {
                yield $relative => [$file->getPathname(), $layer];
            }
        }
        // Au moins un cas pour que la suite reste valide sur un projet sans classe métier.
        yield 'src/Kernel.php' => [$src.'/Kernel.php', 'Kernel'];
    }

    #[DataProvider('phpFiles')]
    public function testLayerOnlyDependsOnAllowedNamespaces(string $path, string $layer): void
    {
        $code = (string) file_get_contents($path);
        preg_match_all('/^use\s+(?:function\s+|const\s+)?([^;\s]+)/m', $code, $matches);

        foreach ($matches[1] as $import) {
            foreach (self::FORBIDDEN[$layer] ?? [] as $forbidden) {
                $pattern = '/^'.str_replace('\\*', '[A-Za-z0-9]+', preg_quote($forbidden, '/')).'/';
                self::assertDoesNotMatchRegularExpression($pattern, $import, \sprintf('La couche %s ne doit pas dépendre de « %s » (%s).', $layer, $import, $path));
            }
        }
        $this->addToAssertionCount(1);
    }
}
