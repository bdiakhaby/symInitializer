<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\SymfonyReleases;

use App\Catalog\Domain\Model\SymfonyRelease;
use App\Catalog\Domain\Port\SymfonyReleases;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;
use UnexpectedValueException;

/**
 * Branches Symfony maintenues d'après symfony.com/releases.json (mis en cache),
 * avec repli sur la liste versionnée config/symfony_releases.yaml si le service est injoignable.
 *
 * Retenues : branches « supported » et « security maintained », jusqu'à la dernière stable incluse
 * (une branche en développement n'est jamais proposée).
 */
final class SymfonyDotComReleases implements SymfonyReleases
{
    /** @var list<SymfonyRelease>|null */
    private ?array $memo = null;

    /**
     * @param list<array{version: string, lts?: bool, eom?: string|null, min_php: string, security_only?: bool}> $fallback
     */
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
        private readonly LoggerInterface $logger,
        #[Autowire('%symi.symfony_releases.url%')] private readonly string $baseUrl,
        #[Autowire('%symi.symfony_releases.ttl%')] private readonly int $ttl,
        #[Autowire('%symi.symfony_releases.fallback%')] private readonly array $fallback,
    ) {
    }

    public function supported(): array
    {
        if (null !== $this->memo) {
            return $this->memo;
        }
        $rows = $this->fallback;
        if ('' !== $this->baseUrl) {
            try {
                $rows = $this->cache->get('symi_symfony_releases', function (ItemInterface $item): array {
                    $item->expiresAfter($this->ttl);

                    return $this->fetch();
                });
            } catch (Throwable $e) {
                $this->logger->warning('Versions Symfony : symfony.com injoignable, liste de repli utilisée.', ['exception' => $e->getMessage()]);
            }
        }

        return $this->memo = $this->hydrate($rows);
    }

    /**
     * @return list<array{version: string, lts?: bool, eom?: string|null, min_php: string, security_only?: bool}>
     */
    private function fetch(): array
    {
        $summary = $this->httpClient->request('GET', rtrim($this->baseUrl, '/').'.json', ['timeout' => 5])->toArray();
        $latest = (string) ($summary['latest_stable_version'] ?? '');
        $supported = array_map(strval(...), (array) ($summary['supported_versions'] ?? []));
        $securityOnly = array_map(strval(...), (array) ($summary['security_maintained_versions'] ?? []));
        $minPhp = (array) ($summary['min_php_requirements'] ?? []);
        $fallbackEom = array_column($this->fallback, 'eom', 'version');

        $rows = [];
        foreach (array_unique([...$supported, ...$securityOnly]) as $version) {
            if ('' === $latest || version_compare($version, $latest, '>') || !isset($minPhp[$version])) {
                continue;
            }
            $details = [];
            try {
                $details = $this->httpClient->request('GET', rtrim($this->baseUrl, '/').'/'.rawurlencode($version).'.json', ['timeout' => 5])->toArray();
            } catch (Throwable) {
                // Détails facultatifs : la date de fin de maintenance de repli est utilisée.
            }
            $isSecurityOnly = !\in_array($version, $supported, true);
            $rows[] = [
                'version' => $version,
                'lts' => (bool) ($details['is_lts'] ?? \in_array($version, ['6.4', '7.4'], true)),
                'eom' => isset($details['eom'], $details['eol']) ? (string) ($isSecurityOnly ? $details['eol'] : $details['eom']) : ($fallbackEom[$version] ?? null),
                'min_php' => (string) $minPhp[$version],
                'security_only' => $isSecurityOnly,
            ];
        }
        if ([] === $rows) {
            throw new UnexpectedValueException('releases.json ne contient aucune version exploitable.');
        }

        return $rows;
    }

    /**
     * @param list<array{version: string, lts?: bool, eom?: string|null, min_php: string, security_only?: bool}> $rows
     *
     * @return list<SymfonyRelease>
     */
    private function hydrate(array $rows): array
    {
        $releases = array_map(static fn (array $r): SymfonyRelease => new SymfonyRelease(
            (string) $r['version'], (bool) ($r['lts'] ?? false), $r['eom'] ?? null, (string) $r['min_php'], (bool) ($r['security_only'] ?? false),
        ), $rows);
        usort($releases, static fn (SymfonyRelease $a, SymfonyRelease $b): int => version_compare($b->version, $a->version));

        return $releases;
    }
}
