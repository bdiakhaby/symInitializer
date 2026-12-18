<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Logging;

use Monolog\Attribute\AsMonologProcessor;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Masque les jetons OAuth et secrets connus avant écriture dans les journaux (ADR-0007).
 */
#[AsMonologProcessor]
final class SecretMaskingProcessor implements ProcessorInterface
{
    private const array PATTERNS = [
        '/\b(gh[pousr]_[A-Za-z0-9]{20,})\b/',
        '/\b(github_pat_[A-Za-z0-9_]{20,})\b/',
        '/\b(glpat-[A-Za-z0-9_\-]{16,})\b/',
        '/(access_token|refresh_token|client_secret|password)(["\']?\s*[:=]\s*["\']?)[^"\'&\s,}]+/i',
        '#(https?://)[^/@\s:]+:[^/@\s]+@#',
    ];

    private const array REPLACEMENTS = ['***', '***', '***', '$1$2***', '$1***:***@'];

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: self::mask($record->message),
            context: self::maskArray($record->context),
        );
    }

    public static function mask(string $value): string
    {
        return (string) preg_replace(self::PATTERNS, self::REPLACEMENTS, $value);
    }

    /**
     * @param array<mixed> $values
     *
     * @return array<mixed>
     */
    private static function maskArray(array $values): array
    {
        foreach ($values as $key => $value) {
            if (\is_string($key) && preg_match('/token|secret|password/i', $key)) {
                $values[$key] = '***';
            } elseif (\is_string($value)) {
                $values[$key] = self::mask($value);
            } elseif (\is_array($value)) {
                $values[$key] = self::maskArray($value);
            }
        }

        return $values;
    }
}
