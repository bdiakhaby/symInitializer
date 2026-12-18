<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog;

use App\Catalog\Domain\Model\Condition;
use App\Catalog\Domain\Model\FrameworkRelease;
use App\Catalog\Domain\Model\OptionDefinition;
use App\Catalog\Domain\Model\StarterVersion;
use App\Catalog\Domain\Service\FrameworkVersionPolicy;
use App\Catalog\Infrastructure\SymfonyReleases\EndOfLifeDateReleases;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

/** Versions d'Angular et de React : maintenues uniquement, la plus récente présélectionnée, option masquée si non applicable. */
final class FrameworkVersionsTest extends TestCase
{
    public function testMaintainedVersionsAreReadFromEndOfLifeDate(): void
    {
        $http = new MockHttpClient(static fn (string $method, string $url): MockResponse => match (true) {
            str_ends_with($url, '/angular.json') => new JsonMockResponse([
                ['cycle' => '22', 'eol' => '2028-06-30', 'support' => '2027-06-30'],
                ['cycle' => '21', 'eol' => '2027-06-30', 'support' => '2026-06-03'],
                ['cycle' => '20', 'eol' => '2026-11-28', 'support' => '2025-11-19'],
            ]),
            str_ends_with($url, '/react.json') => new JsonMockResponse([
                ['cycle' => '19', 'eol' => false, 'support' => true],
                ['cycle' => '18', 'eol' => false, 'support' => '2024-12-05'],
            ]),
            default => new MockResponse('', ['http_code' => 404]),
        });
        $releases = new EndOfLifeDateReleases($http, new ArrayAdapter(), new NullLogger(), new MockClock('2026-12-17'), 'https://endoflife.date/api', 3600, []);

        $angular = $releases->supported('angular');
        self::assertSame(['22', '21'], array_map(static fn (FrameworkRelease $r): string => $r->version, $angular));
        self::assertSame('06/2028', $angular[0]->endOfMaintenance);
        self::assertTrue($angular[1]->longTermSupportOnly);
        self::assertSame(['19'], array_map(static fn (FrameworkRelease $r): string => $r->version, $releases->supported('react')));
    }

    public function testFallbackIsUsedWhenEndOfLifeDateIsUnreachable(): void
    {
        $releases = new EndOfLifeDateReleases(new MockHttpClient(new MockResponse('', ['error' => 'hors ligne'])), new ArrayAdapter(), new NullLogger(), new MockClock(), 'https://endoflife.date/api', 3600, ['react' => [['version' => '19', 'eom' => null]]]);

        self::assertSame('19', $releases->supported('react')[0]->version);
        self::assertSame([], $releases->supported('vue'));
    }

    public function testOnlyTestedAndMaintainedVersionsAreOfferedAndHiddenOptionsKeepTheirDefault(): void
    {
        $starter = FrameworkVersionPolicy::apply($this->starter(), static fn (string $framework): array => 'angular' === $framework
            ? [new FrameworkRelease('angular', '21', '06/2027', true), new FrameworkRelease('angular', '22', '06/2028')]
            : []);

        $option = $starter->options['angular_version'];
        self::assertSame(['21'], array_map(strval(...), array_keys($option->choices)), '22 non testée par le starter, 20 plus maintenue.');
        self::assertSame('Angular 21 — support long terme (correctifs de sécurité), maintenue jusqu\'en 06/2027', $option->labelOf('21'));
        self::assertSame('21', $option->default);

        $resolved = $starter->resolveOptions(['frontend' => 'react', 'angular_version' => '99']);
        self::assertSame('21', $resolved['angular_version'], 'Option non applicable : valeur par défaut, saisie ignorée.');
        self::assertArrayNotHasKey('angular_version', $starter->visibleOptions($resolved));
        self::assertArrayHasKey('angular_version', $starter->visibleOptions(['frontend' => 'angular']));
    }

    private function starter(): StarterVersion
    {
        return new StarterVersion(
            'demo', '1.0.0', 'Démo', '', '', '', [], [], new DateTimeImmutable('2026-01-01'), true,
            [
                'frontend' => new OptionDefinition('frontend', 'Frontend', ['angular' => 'Angular', 'react' => 'React'], 'angular'),
                'angular_version' => new OptionDefinition('angular_version', 'Angular', ['20' => '20', '21' => '21'], '20', visibleWhen: new Condition(['frontend' => ['angular']]), releases: 'angular'),
            ],
            [], [], [], [], [], '/tmp',
        );
    }
}
