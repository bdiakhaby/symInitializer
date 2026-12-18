<?php

declare(strict_types=1);

namespace App\Generation\Infrastructure\Template;

use App\Generation\Application\Port\TemplateRenderer;
use App\Generation\Domain\Exception\TemplateRenderingFailed;
use Twig\Environment;
use Twig\Error\Error;
use Twig\Extension\SandboxExtension;
use Twig\Lexer;
use Twig\Loader\ArrayLoader;
use Twig\Sandbox\SecurityPolicy;

/**
 * Rendu des fichiers « .tpl » (ADR-0004) : Twig en bac à sable, délimiteurs dédiés
 * [[ … ]], [% … %], [# … #] pour ne pas entrer en conflit avec les gabarits Twig
 * que contiennent les starters eux-mêmes. Aucune fonction, méthode ni propriété d'objet.
 */
final class SandboxedTwigRenderer implements TemplateRenderer
{
    private const array TAGS = ['if', 'for', 'set'];
    private const array FILTERS = ['lower', 'upper', 'capitalize', 'title', 'replace', 'join', 'json_encode', 'default', 'trim', 'length', 'first', 'last', 'keys', 'split'];

    public function render(string $template, array $variables, string $name): string
    {
        $twig = new Environment(new ArrayLoader([$name => $template]), [
            'autoescape' => false,
            'strict_variables' => true,
            'cache' => false,
            'optimizations' => -1,
        ]);
        $twig->setLexer(new Lexer($twig, [
            'tag_comment' => ['[#', '#]'],
            'tag_block' => ['[%', '%]'],
            'tag_variable' => ['[[', ']]'],
            'interpolation' => ['#{', '}'],
        ]));
        $twig->addExtension(new SandboxExtension(new SecurityPolicy(self::TAGS, self::FILTERS, [], [], []), true));

        // Un avertissement PHP pendant le rendu (ex. tableau affiché comme texte) est une erreur de gabarit,
        // quel que soit l'environnement : sans cela, le texte « Array » serait écrit en silence hors mode debug.
        set_error_handler(static function (int $severity, string $message) use ($name): never {
            throw new TemplateRenderingFailed(\sprintf('Rendu impossible de %s : %s', $name, $message));
        });
        try {
            return $twig->render($name, $variables);
        } catch (Error $e) {
            $cause = $e->getPrevious() instanceof TemplateRenderingFailed ? $e->getPrevious()->getMessage() : null;

            throw new TemplateRenderingFailed($cause ?? \sprintf('Rendu impossible de %s : %s', $name, $e->getRawMessage()), 0, $e);
        } finally {
            restore_error_handler();
        }
    }
}
