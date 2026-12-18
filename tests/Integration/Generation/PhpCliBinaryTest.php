<?php

declare(strict_types=1);

namespace App\Tests\Integration\Generation;

use App\Generation\Domain\Exception\TemplateRenderingFailed;
use App\Generation\Infrastructure\Template\CompositeSyntaxChecker;
use App\Generation\Infrastructure\Template\PhpCliBinary;
use PHPUnit\Framework\TestCase;

/**
 * La vérification « php -l » doit utiliser le PHP CLI, même quand la génération tourne sous php-fpm
 * (symfony serve, nginx) : PHP_BINARY y désigne php-fpm, qui ne sait pas analyser un fichier.
 */
final class PhpCliBinaryTest extends TestCase
{
    public function testUnderPhpFpmTheCliBinaryNextToItIsUsed(): void
    {
        $fpm = \dirname(\PHP_BINARY, 2).'/sbin/php-fpm';
        $binary = new PhpCliBinary(null, 'fpm-fcgi', $fpm);

        self::assertStringEndsNotWith('php-fpm', $binary->path());
        $checker = new CompositeSyntaxChecker($binary);
        self::assertNull($checker->check('ok.php', "<?php\nreturn [];\n"));
        self::assertStringStartsWith('PHP invalide', (string) $checker->check('ko.php', "<?php\nreturn [;\n"));
    }

    public function testAConfiguredServerBinaryIsRejectedWithAClearMessage(): void
    {
        $this->expectException(TemplateRenderingFailed::class);
        $this->expectExceptionMessage('PHP_CLI_BINARY');

        (new PhpCliBinary('/usr/sbin/php-fpm8.4', 'fpm-fcgi', '/usr/sbin/php-fpm8.4'))->path();
    }

    public function testTheCurrentBinaryIsUsedFromTheCommandLine(): void
    {
        self::assertSame(\PHP_BINARY, (new PhpCliBinary(null, 'cli', \PHP_BINARY))->path());
    }
}
