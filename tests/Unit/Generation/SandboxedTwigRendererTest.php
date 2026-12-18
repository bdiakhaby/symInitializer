<?php

declare(strict_types=1);

namespace App\Tests\Unit\Generation;

use App\Generation\Domain\Exception\TemplateRenderingFailed;
use App\Generation\Infrastructure\Template\SandboxedTwigRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** ADR-0004 : rendu en bac à sable avec délimiteurs dédiés. */
final class SandboxedTwigRendererTest extends TestCase
{
    public function testRendersVariablesConditionsAndLoops(): void
    {
        $template = "[# commentaire #]name: [[ project.name ]]\n[% if options.database == 'postgresql' %]pg[% else %]other[% endif %]\n[% for t in list %][[ t|upper ]][% endfor %]";
        $output = (new SandboxedTwigRenderer())->render($template, ['project' => ['name' => 'demo'], 'options' => ['database' => 'postgresql'], 'list' => ['a', 'b']], 'x.tpl');

        // Comme Twig, un saut de ligne suivant une balise de bloc est supprimé.
        self::assertSame("name: demo\npgAB", $output);
    }

    public function testRegularTwigSyntaxIsLeftUntouched(): void
    {
        $template = '{{ app.user }} {% block body %}{% endblock %} [[ project.name ]]';

        self::assertSame('{{ app.user }} {% block body %}{% endblock %} demo', (new SandboxedTwigRenderer())->render($template, ['project' => ['name' => 'demo']], 'base.html.twig.tpl'));
    }

    public function testUnknownVariableFails(): void
    {
        $this->expectException(TemplateRenderingFailed::class);
        (new SandboxedTwigRenderer())->render('[[ missing ]]', [], 'x.tpl');
    }

    #[DataProvider('forbiddenConstructs')]
    public function testSandboxForbidsDangerousConstructs(string $template): void
    {
        $this->expectException(TemplateRenderingFailed::class);
        (new SandboxedTwigRenderer())->render($template, ['project' => ['name' => 'demo']], 'x.tpl');
    }

    /** @return iterable<string, array{string}> */
    public static function forbiddenConstructs(): iterable
    {
        yield 'include' => ["[% include 'x' %]"];
        yield 'fonction' => ['[[ range(1, 3)|join ]]'];
        yield 'filtre non autorisé' => ['[[ project.name|map(v => v) ]]'];
        yield 'macro' => ['[% macro x() %][% endmacro %]'];
        yield 'source' => ["[[ source('x') ]]"];
    }

    /** Un tableau affiché comme texte (ex. « [![[[ x ]]] » lu comme le tableau [x]) échoue dans tous les environnements. */
    public function testAnArrayPrintedAsTextFailsInsteadOfWritingArray(): void
    {
        $this->expectException(TemplateRenderingFailed::class);
        $this->expectExceptionMessage('Array to string conversion');

        (new SandboxedTwigRenderer())->render('[![[[ fw ]]](badge)', ['fw' => 'React'], 'README.md.tpl');
    }
}
