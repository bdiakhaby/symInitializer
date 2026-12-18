<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\SymfonyReleases;

use App\Catalog\Domain\Model\FrameworkRelease;
use App\Catalog\Domain\Port\FrameworkReleases;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;
use UnexpectedValueException;

/**
 * Versions maintenues des frameworks frontend d'après endoflife.date (mis en cache),
 * avec repli sur config/frontend_releases.yaml si le service est injoignable.
 *
 * Maintenue = date de fin de vie (eol) future, ou, sans date, support actif (React).
 */
final class EndOfLifeDateReleases implements FrameworkReleases
{
    /** @var array<string, list<FrameworkRelease>> */
    private array $memo = [];

    /**
     * @param array<string, list<array{version: string, eom?: string|null, lts_only?: bool}>> $fallback
     */
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
        private readonly LoggerInterface $logger,
        private readonly ClockInterface $clock,
        #[Autowire('%symi.frontend_releases.url%')] private readonly string $baseUrl,
        #[Autowire('%symi.frontend_releases.ttl%')] private readonly int $ttl,
        #[Autowire('%symi.frontend_releases.fallback%')] private readonly array $fallback,
    ) {
    }

    public function supported(string $framework): array
    {
        if (!preg_match('/^[a-z][a-z0-9-]{0,40}$/', $framework)) {
            return [];
        }
        if (isset($this->memo[$framework])) {
            return $this->memo[$framework];
        }
        $rows = $this->fallback[$framework] ?? [];
        if ('' !== $this->baseUrl) {
            try {
                $rows = $this->cache->get('symi_releases_'.$framework, function (ItemInterface $item) use ($framework): array {
                    $item->expiresAfter($this->ttl);

                    return $this->fetch($framework);
                });
            } catch (Throwable $e) {
                $this->logger->warning('Versions {framework} : endoflife.date injoignable, liste de repli utilisée.', ['framework' => $framework, 'exception' => $e->getMessage()]);
            }
        }

        return $this->memo[$framework] = array_map(
            static fn (array $r): FrameworkRelease => new FrameworkRelease($framework, (string) $r['version'], $r['eom'] ?? null, (bool) ($r['lts_only'] ?? false)),
            $rows,
        );
    }

    /**
     * @return list<array{version: string, eom: string|null, lts_only: bool}>
     */
    private function fetch(string $framework): array
    {
        $cycles = $this->httpClient->request('GET', rtrim($this->baseUrl, '/').'/'.$framework.'.json', ['timeout' => 5])->toArray();
        $today = $this->clock->now()->format('Y-m-d');
        $rows = [];
        foreach ($cycles as $cycle) {
            if (!\is_array($cycle) || !isset($cycle['cycle']) || !preg_match('/^\d+$/', (string) $cycle['cycle'])) {
                continue;
            }
            $eol = $cycle['eol'] ?? false;
            $support = $cycle['support'] ?? false;
            $maintained = \is_string($eol) ? $eol > $today : (true === $support || (\is_string($support) && $support > $today));
            if (!$maintained) {
                continue;
            }
            $rows[] = [
                'version' => (string) $cycle['cycle'],
                'eom' => \is_string($eol) ? substr($eol, 5, 2).'/'.substr($eol, 0, 4) : null,
                'lts_only' => \is_string($support) && $support <= $today,
            ];
        }
        if ([] === $rows) {
            throw new UnexpectedValueException('endoflife.date ne renvoie aucune version maintenue pour '.$framework.'.');
        }

        return $rows;
    }
}
