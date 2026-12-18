<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog;

use App\Catalog\Domain\Exception\IncompatibleOptions;
use App\Catalog\Domain\Model\OptionDefinition;
use App\Catalog\Domain\Model\StarterVersion;
use App\Catalog\Domain\Model\SymfonyRelease;
use App\Catalog\Domain\Service\SymfonyVersionPolicy;
use App\Catalog\Infrastructure\SymfonyReleases\SymfonyDotComReleases;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

/** Versions Symfony proposées aux starters : maintenues uniquement, dernière stable par défaut, PHP filtré. */
final class SymfonyVersionsTest extends TestCase
{
    private const array FALLBACK = [
        ['version' => '7.4', 'lts' => true, 'eom' => '11/2028', 'min_php' => '8.2.0'],
        ['version' => '8.2', 'lts' => false, 'eom' => '07/2027', 'min_php' => '8.4.0'],
    ];

    public function testOnlyMaintainedVersionsDeclaredByTheStarterAreOfferedLatestFirst(): void
    {
        $starter = SymfonyVersionPolicy::apply($this->starter(['6.4', '7.4', '8.1', '8.2'], '7.4'), [
            new SymfonyRelease('7.4', true, '11/2028', '8.2.0'),
            new SymfonyRelease('8.2', false, '07/2027', '8.4.0'),
            new SymfonyRelease('8.1', false, '01/2027', '8.4.0'),
            new SymfonyRelease('5.4', true, null, '7.2.5', true), // non déclarée par le starter
        ]);

        $option = $starter->options['symfony_version'];
        self::assertSame(['8.2', '8.1', '7.4'], array_map(strval(...), array_keys($option->choices)));
        self::assertSame('8.2', $option->default);
        self::assertSame('Symfony 8.2 — dernière version stable, maintenue jusqu\'en 07/2027', $option->choices['8.2']);
        self::assertSame('Symfony 7.4 LTS — maintenue jusqu\'en 11/2028', $option->choices['7.4']);
    }

    public function testPhpVersionsAreFilteredByTheChosenSymfonyVersion(): void
    {
        $starter = SymfonyVersionPolicy::apply($this->starter(['7.4', '8.2'], '8.2', ['8.2', '8.4']), [
            new SymfonyRelease('8.2', false, null, '8.4.0'),
            new SymfonyRelease('7.4', true, null, '8.2.0'),
        ]);

        self::assertSame(['php_version' => '8.2', 'symfony_version' => '7.4'], $starter->resolveOptions(['php_version' => '8.2', 'symfony_version' => '7.4']));
        $this->expectException(IncompatibleOptions::class);
        $this->expectExceptionMessage('Symfony 8.2 exige PHP 8.4.0 ou supérieur.');
        $starter->resolveOptions(['php_version' => '8.2', 'symfony_version' => '8.2']);
    }

    public function testReleasesAreReadFromSymfonyDotComAndCached(): void
    {
        $calls = 0;
        $http = new MockHttpClient(static function (string $method, string $url) use (&$calls): MockResponse {
            ++$calls;

            return match (true) {
                str_ends_with($url, '/releases.json') => new JsonMockResponse([
                    'latest_stable_version' => '8.2',
                    'supported_versions' => ['7.4', '8.1', '8.2'],
                    'security_maintained_versions' => ['6.4'],
                    'maintained_versions' => ['7.4', '8.1', '8.2', '8.3'],
                    'min_php_requirements' => ['6.4' => '8.1.0', '7.4' => '8.2.0', '8.1' => '8.4.0', '8.2' => '8.4.0', '8.3' => '8.4.0'],
                ]),
                str_ends_with($url, '/8.2.json') => new JsonMockResponse(['is_lts' => false, 'eom' => '07/2027', 'eol' => '07/2027']),
                default => new MockResponse('', ['http_code' => 404]),
            };
        });
        $cache = new ArrayAdapter();

        $releases = new SymfonyDotComReleases($http, $cache, new NullLogger(), 'https://symfony.com/releases', 3600, self::FALLBACK);
        $versions = $releases->supported();
        (new SymfonyDotComReleases($http, $cache, new NullLogger(), 'https://symfony.com/releases', 3600, self::FALLBACK))->supported();

        self::assertSame(['8.2', '8.1', '7.4', '6.4'], array_map(static fn (SymfonyRelease $r): string => $r->version, $versions));
        self::assertSame('07/2027', $versions[0]->endOfMaintenance);
        self::assertSame('11/2028', $versions[2]->endOfMaintenance, 'date de repli si le détail est indisponible');
        self::assertTrue($versions[3]->securityFixesOnly);
        self::assertSame(5, $calls, 'un appel de synthèse + un par version, puis le cache');
    }

    public function testFallbackListIsUsedWhenSymfonyDotComIsUnreachable(): void
    {
        $http = new MockHttpClient(new MockResponse('', ['error' => 'réseau indisponible']));

        $releases = new SymfonyDotComReleases($http, new ArrayAdapter(), new NullLogger(), 'https://symfony.com/releases', 3600, self::FALLBACK);

        self::assertSame(['8.2', '7.4'], array_map(static fn (SymfonyRelease $r): string => $r->version, $releases->supported()));
    }

    /**
     * @param list<string> $symfony
     * @param list<string> $php
     */
    private function starter(array $symfony, string $default, array $php = ['8.4', '8.5']): StarterVersion
    {
        return new StarterVersion(
            'demo', '1.0.0', 'Démo', '', '', '', [], [], new DateTimeImmutable('2026-01-01'), true,
            [
                'php_version' => new OptionDefinition('php_version', 'PHP', array_combine($php, $php), $php[0]),
                'symfony_version' => new OptionDefinition('symfony_version', 'Symfony', array_combine($symfony, $symfony), $default),
            ],
            [], [], [], [], [], '/tmp',
        );
    }
}
