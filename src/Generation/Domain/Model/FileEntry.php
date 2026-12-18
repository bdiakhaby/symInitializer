<?php

declare(strict_types=1);

namespace App\Generation\Domain\Model;

/**
 * Fichier du projet en cours de génération (contenu en mémoire).
 */
final readonly class FileEntry
{
    public function __construct(
        public string $sourcePath,
        public string $content,
        public bool $executable,
        public bool $rendered = false,
    ) {
    }

    public function withContent(string $content, bool $rendered): self
    {
        return new self($this->sourcePath, $content, $this->executable, $rendered);
    }
}
