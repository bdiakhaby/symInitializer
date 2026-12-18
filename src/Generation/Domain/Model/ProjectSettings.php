<?php

declare(strict_types=1);

namespace App\Generation\Domain\Model;

use App\Generation\Domain\Exception\InvalidGenerationRequest;

/**
 * Paramètres communs à tous les starters (cahier des charges §6.3). Toutes les valeurs sont
 * validées par liste blanche : elles finissent dans des chemins, des fichiers
 * et des commandes Git (cahier des charges §10).
 */
final readonly class ProjectSettings
{
    public const string NAME_PATTERN = '/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/';
    public const string VENDOR_PATTERN = '/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/';

    public string $description;

    public function __construct(
        public string $name,
        string $description,
        public string $vendor,
        public string $repositoryName,
    ) {
        self::assertSlug($name, 'Nom du projet', 2, 50);
        self::assertSlug($vendor, 'Vendor', 2, 39);
        self::assertSlug($repositoryName, 'Nom du dépôt', 2, 80);
        $description = trim(preg_replace('/\s+/', ' ', $description) ?? '');
        if (mb_strlen($description) > 300 || preg_match('/[\x00-\x1F\x7F]/', $description)) {
            throw new InvalidGenerationRequest('La description doit faire au plus 300 caractères imprimables.');
        }
        $this->description = $description;
    }

    public function package(): string
    {
        return $this->vendor.'/'.$this->name;
    }

    /** « mon-projet » → « Mon projet » */
    public function title(): string
    {
        return ucfirst(str_replace('-', ' ', $this->name));
    }

    /** « mon-projet » → « MonProjet » */
    public function pascalCase(): string
    {
        return str_replace(' ', '', ucwords(str_replace('-', ' ', $this->name)));
    }

    private static function assertSlug(string $value, string $label, int $min, int $max): void
    {
        $length = \strlen($value);
        if ($length < $min || $length > $max || !preg_match(self::NAME_PATTERN, $value)) {
            throw new InvalidGenerationRequest(\sprintf('%s invalide : %d à %d caractères, minuscules, chiffres et tirets simples, commençant par une lettre.', $label, $min, $max));
        }
    }
}
