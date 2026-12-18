<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog;

use App\Catalog\Domain\Exception\IncompatibleOptions;
use App\Catalog\Domain\Exception\UnknownStarter;
use App\Catalog\Infrastructure\Yaml\YamlStarterCatalog;
use App\Generation\Application\Engine\ReadmeConformity;
use PHPUnit\Framework\TestCase;

/** UC-02 / AC-01 à AC-03 : catalogue versionné, options et compatibilités. */
final class YamlStarterCatalogTest extends TestCase
{
    private YamlStarterCatalog $catalog;

    protected function setUp(): void
    {
        $this->catalog = new YamlStarterCatalog(\dirname(__DIR__, 2).'/Fixtures/starters');
    }

    public function testVersionsAreLoadedAndLatestIsSelected(): void
    {
        $starter = $this->catalog->get('demo');

        self::assertSame('1.1.0', $starter->latest()->version);
        self::assertSame('1.0.0', $starter->version('1.0.0')->version);
        self::assertSame(['1.1.0'], array_map(static fn ($v): string => $v->version, $starter->maintainedVersions()));
    }

    public function testDefaultsAreAppliedAndUnknownOptionsRejected(): void
    {
        $version = $this->catalog->get('demo')->latest();

        self::assertSame(['database' => 'postgresql', 'orm' => 'doctrine'], $version->resolveOptions([]));

        $this->expectException(IncompatibleOptions::class);
        $version->resolveOptions(['inexistante' => 'x']);
    }

    public function testValueOutsideChoicesIsRejected(): void
    {
        $this->expectException(IncompatibleOptions::class);
        $this->catalog->get('demo')->latest()->resolveOptions(['database' => 'sqlite; rm -rf /']);
    }

    public function testIncompatibleCombinationIsRejectedWithItsMessage(): void
    {
        try {
            $this->catalog->get('demo')->latest()->resolveOptions(['database' => 'none', 'orm' => 'doctrine']);
            self::fail('Combinaison incompatible acceptée.');
        } catch (IncompatibleOptions $e) {
            self::assertStringContainsString('Doctrine exige une base de données.', $e->getMessage());
        }

        self::assertSame(['database' => 'none', 'orm' => 'none'], $this->catalog->get('demo')->latest()->resolveOptions(['database' => 'none', 'orm' => 'none']));
    }

    public function testUnknownStarter(): void
    {
        $this->expectException(UnknownStarter::class);
        $this->catalog->get('inconnu');
    }

    public function testShippedStarterManifestIsValid(): void
    {
        $catalog = new YamlStarterCatalog(\dirname(__DIR__, 3).'/starters');
        $version = $catalog->get('symfony-twig')->latest();

        self::assertSame('1.0.0', $version->version);
        self::assertArrayHasKey('database', $version->resolveOptions([]));
    }

    /**
     * Cahier des charges §9 / AC-17 : chaque starter fournit un README.md à remplir à la génération ; il reprend toutes les
     * rubriques du modèle de référence, qui n'est plus copié tel quel dans les projets.
     */
    public function testEveryStarterReadmeTemplateKeepsTheReferenceStructure(): void
    {
        $root = \dirname(__DIR__, 3);
        $reference = ReadmeConformity::headings((string) file_get_contents($root.'/starters/_shared/README_template_projet.md'));
        self::assertGreaterThan(30, \count($reference));

        self::assertSame([], glob($root.'/starters/*/*/template/README.md') ?: [], 'Plus de copie brute du modèle dans les starters.');
        $readmes = array_merge(glob($root.'/starters/*/*/template/README.md.tpl') ?: [], glob($root.'/starters/*/*/template/*/README.md.tpl') ?: []);
        self::assertCount(4, $readmes, 'Twig, puis API : monodépôt, backend et frontend séparés.');
        foreach ($readmes as $readme) {
            $headings = ReadmeConformity::headings((string) file_get_contents($readme));
            self::assertSame([], array_values(array_diff($reference, $headings)), $readme.' : rubriques du modèle manquantes.');
        }
    }
}
