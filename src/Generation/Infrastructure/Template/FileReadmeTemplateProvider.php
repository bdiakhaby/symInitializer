<?php

declare(strict_types=1);

namespace App\Generation\Infrastructure\Template;

use App\Generation\Application\Port\ReadmeTemplateProvider;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class FileReadmeTemplateProvider implements ReadmeTemplateProvider
{
    public function __construct(
        #[Autowire('%symi.readme_template%')] private string $path,
    ) {
    }

    public function content(): ?string
    {
        if (!is_file($this->path)) {
            return null;
        }
        $content = file_get_contents($this->path);

        return false === $content || '' === trim($content) ? null : $content;
    }
}
