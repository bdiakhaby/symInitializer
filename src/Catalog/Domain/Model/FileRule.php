<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Model;

/**
 * Règle appliquée aux fichiers du template dont le chemin relatif correspond au motif.
 * Motif : glob avec « * » (hors « / ») et « ** » (n'importe quelle profondeur).
 */
final readonly class FileRule
{
    private string $regex;

    public function __construct(public string $pattern, public Condition $includeWhen)
    {
        $this->regex = self::toRegex($pattern);
    }

    public function appliesTo(string $relativePath): bool
    {
        return 1 === preg_match($this->regex, $relativePath);
    }

    public static function toRegex(string $glob): string
    {
        $regex = '';
        $length = \strlen($glob);
        for ($i = 0; $i < $length; ++$i) {
            $char = $glob[$i];
            if ('*' === $char && '*' === ($glob[$i + 1] ?? '')) {
                $regex .= '.*';
                ++$i;
            } elseif ('*' === $char) {
                $regex .= '[^/]*';
            } elseif ('?' === $char) {
                $regex .= '[^/]';
            } else {
                $regex .= preg_quote($char, '#');
            }
        }

        return '#^'.$regex.'$#';
    }
}
