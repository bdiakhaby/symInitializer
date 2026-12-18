<?php

declare(strict_types=1);

namespace App\Tests\Unit\Generation;

use App\Generation\Domain\Exception\InvalidGenerationRequest;
use App\Generation\Domain\Model\CommitMode;
use App\Generation\Domain\Model\GenerationRequest;
use App\Generation\Domain\Model\ProjectSettings;
use App\Generation\Domain\Model\RemoteTarget;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GenerationRequestTest extends TestCase
{
    public function testProjectSettingsDeriveNames(): void
    {
        $project = new ProjectSettings('mon-projet', "  Une\tdescription  ", 'acme', 'mon-projet');

        self::assertSame('acme/mon-projet', $project->package());
        self::assertSame('Mon projet', $project->title());
        self::assertSame('MonProjet', $project->pascalCase());
        self::assertSame('Une description', $project->description);
    }

    #[DataProvider('invalidNames')]
    public function testInvalidProjectNamesAreRejected(string $name): void
    {
        $this->expectException(InvalidGenerationRequest::class);
        new ProjectSettings($name, '', 'acme', 'depot');
    }

    /** @return iterable<string, array{string}> */
    public static function invalidNames(): iterable
    {
        yield 'majuscules' => ['MonProjet'];
        yield 'espace' => ['mon projet'];
        yield 'injection shell' => ['x;rm -rf'];
        yield 'remontée' => ['../x'];
        yield 'commence par un chiffre' => ['1projet'];
        yield 'double tiret' => ['mon--projet'];
        yield 'trop court' => ['a'];
        yield 'option git' => ['--upload-pack'];
    }

    public function testDescriptionWithControlCharactersIsRejected(): void
    {
        $this->expectException(InvalidGenerationRequest::class);
        new ProjectSettings('projet', "a\x07b", 'acme', 'projet');
    }

    public function testModeAForbidsARemoteAndModeBRequiresOne(): void
    {
        $project = new ProjectSettings('projet', '', 'acme', 'projet');
        $remote = new RemoteTarget('github', 'acme', true);

        try {
            new GenerationRequest('s', '1.0.0', $project, [], CommitMode::LocalOnly, $remote);
            self::fail('Le mode A ne doit accepter aucun dépôt distant.');
        } catch (InvalidGenerationRequest) {
        }

        $this->expectException(InvalidGenerationRequest::class);
        new GenerationRequest('s', '1.0.0', $project, [], CommitMode::LocalAndRemote);
    }

    public function testRoundTripThroughArray(): void
    {
        $request = new GenerationRequest(
            'symfony-twig',
            '1.0.0',
            new ProjectSettings('projet', 'Démo', 'acme', 'depot'),
            ['database' => 'postgresql'],
            CommitMode::LocalAndRemote,
            new RemoteTarget('gitlab', 'groupe/sous-groupe', false, true),
        );

        self::assertEquals($request, GenerationRequest::fromArray($request->toArray()));
    }

    #[DataProvider('invalidNamespaces')]
    public function testRemoteNamespaceIsValidated(string $namespace): void
    {
        $this->expectException(InvalidGenerationRequest::class);
        new RemoteTarget('github', $namespace, true);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidNamespaces(): iterable
    {
        yield 'remontée' => ['acme/../x'];
        yield 'url' => ['https://evil'];
        yield 'espace' => ['ac me'];
        yield 'vide' => [''];
    }
}
