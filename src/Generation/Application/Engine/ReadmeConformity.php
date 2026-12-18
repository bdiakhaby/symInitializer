<?php

declare(strict_types=1);

namespace App\Generation\Application\Engine;

/**
 * README.md d'un projet généré : il reprend toutes les rubriques du modèle de référence (cahier des charges §9),
 * remplies avec les valeurs du projet, sans aucune indication à compléter.
 */
final class ReadmeConformity
{
    /** Motifs d'indication à compléter : ceux du modèle (\[…\], [COMMANDE], AAAA-MM-JJ…) et des moteurs de gabarits. */
    private const array PLACEHOLDERS = [
        'indication entre crochets' => '/\\\\\[|\[[A-Z][A-Z0-9_ ]{2,}\]/u',
        'variable non remplacée' => '/\{\{|\}\}|\[\[|\]\]|\[%|%\]/u',
        'balise à remplacer' => '/<[a-zà-ÿ][a-zà-ÿ _-]*>/u',
        'valeur à compléter' => '/À compléter|À renseigner|à définir|AAAA-MM-JJ|X\.Y\.Z|\bX\.Y\b|001-exemple|Remplacer ce schéma/u',
    ];

    /**
     * @return list<string> problèmes trouvés (vide si conforme)
     */
    public static function problems(string $readme, ?string $reference): array
    {
        $problems = [];
        foreach (self::PLACEHOLDERS as $label => $pattern) {
            if (preg_match($pattern, $readme, $match)) {
                $problems[] = \sprintf('README.md : %s (« %s »)', $label, $match[0]);
            }
        }
        if (null !== $reference) {
            $present = self::headings($readme);
            foreach (self::headings($reference) as $heading) {
                if (!\in_array($heading, $present, true)) {
                    $problems[] = 'README.md : rubrique du modèle absente « '.$heading.' »';
                }
            }
        }

        return $problems;
    }

    /**
     * @return list<string> titres de niveau 2 et 3
     */
    public static function headings(string $markdown): array
    {
        preg_match_all('/^#{2,3} .+$/mu', $markdown, $matches);

        return array_map(trim(...), $matches[0]);
    }
}
