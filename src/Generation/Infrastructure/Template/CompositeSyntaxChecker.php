<?php

declare(strict_types=1);

namespace App\Generation\Infrastructure\Template;

use App\Generation\Application\Port\SyntaxChecker;
use JsonException;
use Symfony\Component\Process\Process;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Vérifie la syntaxe sans exécuter de code : JSON, YAML et « php -l » (analyse seule).
 */
final class CompositeSyntaxChecker implements SyntaxChecker
{
    public function __construct(private readonly PhpCliBinary $php = new PhpCliBinary())
    {
    }

    public function check(string $path, string $content): ?string
    {
        $extension = strtolower(pathinfo($path, \PATHINFO_EXTENSION));

        return match ($extension) {
            'json' => $this->json($content),
            'yaml', 'yml' => $this->yaml($content),
            'php' => $this->php($content),
            default => null,
        };
    }

    private function json(string $content): ?string
    {
        try {
            json_decode($content, flags: \JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            return 'JSON invalide ('.$e->getMessage().')';
        }

        return null;
    }

    private function yaml(string $content): ?string
    {
        try {
            Yaml::parse($content, Yaml::PARSE_CUSTOM_TAGS);
        } catch (ParseException $e) {
            return 'YAML invalide ('.$e->getMessage().')';
        }

        return null;
    }

    private function php(string $content): ?string
    {
        $process = new Process([$this->php->path(), '-n', '-l'], timeout: 20);
        $process->setInput($content);
        $process->run();

        return $process->isSuccessful() ? null : 'PHP invalide ('.trim($process->getOutput().$process->getErrorOutput()).')';
    }
}
