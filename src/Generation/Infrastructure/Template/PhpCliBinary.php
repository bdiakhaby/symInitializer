<?php

declare(strict_types=1);

namespace App\Generation\Infrastructure\Template;

use App\Generation\Domain\Exception\TemplateRenderingFailed;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Binaire PHP en ligne de commande pour « php -l ».
 *
 * Sous php-fpm (symfony serve, nginx) ou CGI, PHP_BINARY désigne php-fpm / php-cgi, qui ne savent pas
 * analyser un fichier : on cherche alors le binaire CLI (PHP_CLI_BINARY, voisin de PHP_BINARY, PATH),
 * et on vérifie qu'il s'agit bien du CLI (« php -v » annonce « (cli) »).
 */
final class PhpCliBinary
{
    private ?string $resolved = null;

    /**
     * @param string $configured chemin explicite (variable d'environnement PHP_CLI_BINARY), vide = détection
     * @param string $sapi       SAPI courante (injectable pour les tests)
     * @param string $current    binaire courant (PHP_BINARY, injectable pour les tests)
     */
    public function __construct(
        #[Autowire('%env(default::PHP_CLI_BINARY)%')] private readonly ?string $configured = null,
        private readonly string $sapi = \PHP_SAPI,
        private readonly string $current = \PHP_BINARY,
    ) {
    }

    public function path(): string
    {
        if (null !== $this->resolved) {
            return $this->resolved;
        }
        $candidates = [];
        if (null !== $this->configured && '' !== $this->configured) {
            $candidates[] = $this->configured;
        } else {
            if ('cli' === $this->sapi && !self::looksLikeServerBinary($this->current)) {
                $candidates[] = $this->current;
            }
            if ('' !== $this->current) {
                // php-fpm installé dans sbin/ à côté de bin/php (Homebrew, distributions Linux).
                $candidates[] = \dirname($this->current).'/php';
                $candidates[] = \dirname($this->current, 2).'/bin/php';
            }
            $candidates[] = \PHP_BINDIR.'/php';
            $candidates[] = (new ExecutableFinder())->find('php') ?? '';
        }

        foreach (array_unique(array_filter($candidates)) as $candidate) {
            if (!self::looksLikeServerBinary($candidate) && is_file($candidate) && is_executable($candidate) && self::isCli($candidate)) {
                return $this->resolved = $candidate;
            }
        }

        throw new TemplateRenderingFailed(\sprintf('Aucun PHP en ligne de commande trouvé pour vérifier la syntaxe PHP (binaire courant : %s). Définissez PHP_CLI_BINARY (ex. /usr/local/bin/php) dans .env.local.', '' !== $this->current ? $this->current : 'inconnu'));
    }

    private static function looksLikeServerBinary(string $path): bool
    {
        return (bool) preg_match('/php[-_]?(fpm|cgi)[\d.]*$/i', basename($path));
    }

    private static function isCli(string $path): bool
    {
        $process = new Process([$path, '-n', '-v'], timeout: 10);
        $process->run();

        return $process->isSuccessful() && str_contains($process->getOutput(), '(cli)');
    }
}
