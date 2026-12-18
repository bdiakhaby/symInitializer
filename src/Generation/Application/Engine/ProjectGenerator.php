<?php

declare(strict_types=1);

namespace App\Generation\Application\Engine;

use App\Catalog\Domain\Model\StarterVersion;
use App\Generation\Application\Port\GitRepository;
use App\Generation\Application\Port\ProjectWriter;
use App\Generation\Application\Port\ReadmeTemplateProvider;
use App\Generation\Application\Port\SyntaxChecker;
use App\Generation\Application\Port\TemplateRenderer;
use App\Generation\Application\Port\TemplateSource;
use App\Generation\Domain\Model\BranchPublicationPolicy;
use App\Generation\Domain\Model\FileTree;
use App\Generation\Domain\Model\GenerationRequest;
use App\Generation\Domain\Model\Step;
use App\Shared\Domain\Exception\DomainException;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

/**
 * Moteur de génération (cahier des charges §7.1, étapes 1 à 10), indépendant de l'interface web
 * et des fournisseurs Git. Il ne s'appuie que sur des ports.
 *
 * Déterminisme : parcours trié, aucune date ni valeur aléatoire injectée,
 * date des commits = date de publication de la version du starter.
 */
final readonly class ProjectGenerator
{
    public const string README_TARGET = 'README.md';
    private const string TEMPLATE_SUFFIX = '.tpl';

    /** Motifs de secrets qui ne doivent jamais apparaître dans un projet généré (cahier des charges §8.3). */
    private const array SECRET_PATTERNS = [
        'clé privée' => '/-----BEGIN (?:RSA |EC |OPENSSH |DSA )?PRIVATE KEY-----/',
        'jeton GitHub' => '/\b(?:gh[pousr]_[A-Za-z0-9]{36}|github_pat_[A-Za-z0-9_]{60,})\b/',
        'jeton GitLab' => '/\bglpat-[A-Za-z0-9_\-]{20}\b/',
        'clé AWS' => '/\bAKIA[0-9A-Z]{16}\b/',
    ];

    public function __construct(
        private TemplateSource $templates,
        private TemplateRenderer $renderer,
        private ProjectWriter $writer,
        private SyntaxChecker $syntax,
        private GitRepository $git,
        private ReadmeTemplateProvider $readme,
        #[Autowire('%env(GITLAB_URL)%')] private string $gitlabUrl = 'https://gitlab.com',
        private ?ClockInterface $clock = null,
        #[Autowire('%symi.generation.max_files%')] private int $maxFiles = 5000,
        #[Autowire('%symi.generation.max_bytes%')] private int $maxBytes = 52_428_800,
    ) {
    }

    public function generate(StarterVersion $starter, GenerationRequest $request, string $outputDirectory, StepListener $listener = new NullStepListener()): GenerationOutcome
    {
        $warnings = [];

        // Option ajoutée au starter après la demande (ex. version du framework frontend) : valeur par défaut,
        // pour qu'une demande antérieure reste générable au lieu d'échouer au rendu des gabarits.
        $missing = array_diff_key($starter->defaults(), $request->options);
        if ([] !== $missing) {
            $request = new GenerationRequest($request->starterId, $request->starterVersion, $request->project, $request->options + $missing, $request->commitMode, $request->remote);
        }

        // 1. Réception des paramètres (déjà validés par les objets-valeur, revalidés ici contre le manifeste).
        $this->run($listener, Step::ReceiveParameters, static function () use ($starter, $request): string {
            $resolved = $starter->resolveOptions($request->options);
            $requested = $request->options;
            ksort($resolved);
            ksort($requested);
            if ($resolved !== $requested) {
                throw new StepFailed(Step::ReceiveParameters, 'Les options ne correspondent pas aux options résolues du starter.');
            }

            return \sprintf('Projet %s, %d option(s), %s.', $request->project->package(), \count($resolved), $request->commitMode->label());
        });

        // 2. Identification du starter.
        $this->run($listener, Step::IdentifyStarter, static function () use ($starter, $request): string {
            if ($starter->starterId !== $request->starterId || $starter->version !== $request->starterVersion) {
                throw new StepFailed(Step::IdentifyStarter, 'La version du starter ne correspond pas à la demande.');
            }

            return \sprintf('%s %s', $starter->name, $starter->version);
        });

        // 3. Récupération de la version du template.
        $template = new FileTree();
        $this->run($listener, Step::FetchTemplate, function () use ($starter, &$template): string {
            $template = $this->templates->load($starter->templateLocation, $this->maxFiles, $this->maxBytes);

            return \sprintf('%d fichiers, empreinte %s.', $template->count(), substr($template->fingerprint(), 0, 12));
        });

        // 4. Application des configurations : variables du projet.
        $variables = [];
        $this->run($listener, Step::ApplyConfiguration, function () use ($starter, $request, &$variables): string {
            $variables = $this->variables($starter, $request);

            return implode(', ', array_map(static fn (string $k, string $v): string => $k.'='.$v, array_keys($request->options), $request->options));
        });

        // 5. Génération de l'arborescence : déplacements conditionnels et découpage en projets.
        /** @var array<string, FileTree> $projects */
        $projects = [];
        $this->run($listener, Step::BuildTree, function () use ($starter, $request, $template, &$projects): string {
            $projects = $this->buildTrees($starter, $request, $template);

            return \sprintf('%d projet(s) : %s.', \count($projects), implode(', ', array_map(static fn (string $n): string => '' === $n ? 'racine' : $n, array_keys($projects))));
        });

        // 6. Remplacement des variables et placeholders.
        $this->run($listener, Step::RenderPlaceholders, function () use (&$projects, $variables): string {
            $rendered = 0;
            foreach ($projects as $name => $tree) {
                $projects[$name] = $this->render($tree, $variables + ['subproject' => $name], $rendered);
            }

            return \sprintf('%d fichier(s) rendu(s).', $rendered);
        });

        // 7. Suppression des fichiers inutiles selon les options.
        $this->run($listener, Step::RemoveUnusedFiles, static function () use (&$projects, $starter, $request): string {
            $removed = 0;
            foreach ($projects as $tree) {
                foreach ($tree->all() as $path => $file) {
                    foreach ($starter->fileRules as $rule) {
                        if ($rule->appliesTo($file->sourcePath) && !$rule->includeWhen->matches($request->options)) {
                            $tree->remove($path);
                            ++$removed;
                            break;
                        }
                    }
                }
            }

            return \sprintf('%d fichier(s) retiré(s).', $removed);
        });

        // Modèle README de référence (cahier des charges §9) : chaque starter fournit un README.md rempli avec les valeurs
        // du projet ; le modèle sert à vérifier qu'il en reprend toutes les rubriques. Il n'est pas copié.
        $readme = $this->readme->content();
        if (null === $readme) {
            $warnings[] = 'Modèle README de référence absent (cahier des charges §9) : les rubriques du README.md n\'ont pas été vérifiées. Déposez starters/_shared/README_template_projet.md.';
        }

        // 8. Vérification de la cohérence.
        $this->run($listener, Step::VerifyConsistency, function () use ($projects, $starter, $readme): string {
            $errors = [];
            foreach ($projects as $name => $tree) {
                $prefix = '' === $name ? '' : $name.': ';
                foreach ($starter->requiredFiles as $required) {
                    if (!$tree->has($required)) {
                        $errors[] = $prefix.'fichier obligatoire manquant '.$required;
                    }
                }
                // Tous les README.md du projet (racine, et par partie dans un monodépôt backend + frontend).
                foreach ($tree->all() as $path => $file) {
                    if (self::README_TARGET === basename($path) && $file->rendered) {
                        foreach (ReadmeConformity::problems($file->content, $readme) as $problem) {
                            $errors[] = $prefix.('README.md' === $path ? '' : \dirname($path).'/').$problem;
                        }
                    }
                }
                foreach ($tree->all() as $path => $file) {
                    if ($file->rendered && preg_match('/\[\[\s*[A-Za-z_][\w.]*\s*\]\]|\[%|%\]/', $file->content)) {
                        $errors[] = $prefix.'placeholder non remplacé dans '.$path;
                    }
                    if (null !== $error = $this->syntax->check($path, $file->content)) {
                        $errors[] = $prefix.$path.' : '.$error;
                    }
                    // Recherche de secrets avant toute écriture sur disque : rien n'est commité si un secret est détecté.
                    foreach (self::SECRET_PATTERNS as $label => $pattern) {
                        if (preg_match($pattern, $file->content)) {
                            $errors[] = \sprintf('%ssecret potentiel (%s) détecté dans %s', $prefix, $label, $path);
                        }
                    }
                }
            }
            if ([] !== $errors) {
                throw new StepFailed(Step::VerifyConsistency, 'Projet incohérent : '.implode(' ; ', \array_slice($errors, 0, 10)));
            }

            return 'Fichiers obligatoires présents, syntaxe JSON/YAML/PHP valide, aucun placeholder résiduel, aucun secret détecté.';
        }, null === $readme);

        // 9. Initialisation de Git (master + develop) dans des répertoires dédiés.
        $generated = [];
        $this->run($listener, Step::InitializeGit, function () use ($projects, $outputDirectory, $starter, $request, &$generated): string {
            foreach ($projects as $name => $tree) {
                $directory = rtrim($outputDirectory, '/').'/'.('' === $name ? $request->project->repositoryName : $request->project->repositoryName.'-'.$name);
                $this->writer->write($tree, $directory);
                $commit = $this->git->initialize(
                    $directory,
                    \sprintf("chore: initialise le projet depuis le starter %s %s\n\nGénéré par symInitializer.", $starter->starterId, $starter->version),
                    $starter->releasedAt,
                );
                $generated[] = new GeneratedProject($name, $directory, basename($directory), $tree->fingerprint(), $commit);
            }

            return implode(', ', array_map(static fn (GeneratedProject $p): string => $p->repositoryName.'@'.substr($p->commit, 0, 10), $generated));
        });

        // 10. Contrôles de génération.
        $this->run($listener, Step::RunChecks, function () use ($generated): string {
            foreach ($generated as $project) {
                if (!$this->git->isClean($project->directory)) {
                    throw new StepFailed(Step::RunChecks, 'Dépôt Git non propre après le commit initial : '.$project->repositoryName);
                }
                $branches = $this->git->branches($project->directory);
                sort($branches);
                if (BranchPublicationPolicy::PUBLISHABLE_BRANCHES !== array_reverse($branches)) {
                    throw new StepFailed(Step::RunChecks, 'Branches attendues : master et develop ; trouvées : '.implode(', ', $branches));
                }
            }

            return 'Dépôts propres, branches master et develop présentes.';
        });

        return new GenerationOutcome($generated, $warnings);
    }

    /**
     * @param callable(): string $action
     */
    private function run(StepListener $listener, Step $step, callable $action, bool $warning = false): void
    {
        $listener->started($step);
        try {
            $message = $action();
        } catch (StepFailed $e) {
            throw $e;
        } catch (DomainException $e) {
            throw new StepFailed($step, $e->getMessage(), $e);
        } catch (Throwable $e) {
            throw new StepFailed($step, 'Erreur technique : '.$e->getMessage(), $e);
        }
        $listener->completed($step, $message, $warning);
    }

    /**
     * @return array<string, mixed>
     */
    private function variables(StarterVersion $starter, GenerationRequest $request): array
    {
        return [
            'project' => [
                'name' => $request->project->name,
                'title' => $request->project->title(),
                'pascal_case' => $request->project->pascalCase(),
                'description' => $request->project->description,
                'vendor' => $request->project->vendor,
                'package' => $request->project->package(),
                'repository' => $request->project->repositoryName,
            ],
            'options' => $request->options,
            'starter' => ['id' => $starter->starterId, 'version' => $starter->version, 'name' => $starter->displayName($request->options)],
            'generation' => [
                'date' => ($this->clock?->now() ?? new DateTimeImmutable())->format('Y-m-d'),
                'clone_url' => $this->cloneUrl($request),
            ],
            'git' => [
                'mode' => $request->commitMode->value,
                'provider' => $request->remote->provider ?? '',
                'namespace' => $request->remote->namespace ?? '',
                'publishable_branches' => BranchPublicationPolicy::PUBLISHABLE_BRANCHES,
            ],
        ];
    }

    /** URL de clonage du dépôt distant (mode B), vide en mode A : le projet est livré en archive. */
    private function cloneUrl(GenerationRequest $request): string
    {
        if (null === $remote = $request->remote) {
            return '';
        }
        $host = 'github' === $remote->provider ? 'https://github.com' : rtrim($this->gitlabUrl, '/');

        return \sprintf('%s/%s/%s.git', $host, $remote->namespace, $request->project->repositoryName);
    }

    /**
     * @return array<string, FileTree>
     */
    private function buildTrees(StarterVersion $starter, GenerationRequest $request, FileTree $template): array
    {
        $moved = new FileTree();
        foreach ($template->all() as $path => $file) {
            foreach ($starter->moves as $move) {
                if ($move->when->matches($request->options) && str_starts_with($path, $move->from)) {
                    $path = $move->to.substr($path, \strlen($move->from));
                    break;
                }
            }
            $path = strtr($path, [
                '__project_name__' => $request->project->name,
                '__vendor__' => $request->project->vendor,
                '__pascal_case__' => $request->project->pascalCase(),
            ]);
            if ($moved->has(FileTree::normalize($path))) {
                throw new StepFailed(Step::BuildTree, 'Collision de chemins dans le template : '.$path);
            }
            $moved->add($path, $file);
        }

        foreach ($starter->splits as $split) {
            if (!$split->when->matches($request->options)) {
                continue;
            }
            $projects = [];
            foreach ($split->projects as $name => $prefix) {
                $tree = new FileTree();
                foreach ($moved->all() as $path => $file) {
                    if (str_starts_with($path, $prefix)) {
                        $tree->add(substr($path, \strlen($prefix)), $file);
                    }
                }
                if (0 === $tree->count()) {
                    throw new StepFailed(Step::BuildTree, \sprintf('Le projet « %s » serait vide (préfixe %s).', $name, $prefix));
                }
                $projects[$name] = $tree;
            }

            return $projects;
        }

        return ['' => $moved];
    }

    /**
     * @param array<string, mixed> $variables
     */
    private function render(FileTree $tree, array $variables, int &$rendered): FileTree
    {
        $result = new FileTree();
        foreach ($tree->all() as $path => $file) {
            if (str_ends_with($path, self::TEMPLATE_SUFFIX)) {
                $target = substr($path, 0, -\strlen(self::TEMPLATE_SUFFIX));
                $content = $this->renderer->render($file->content, $variables, $path);
                if ($result->has($target)) {
                    throw new StepFailed(Step::RenderPlaceholders, 'Collision entre '.$path.' et un fichier existant.');
                }
                $result->add($target, $file->withContent($content, true));
                ++$rendered;
                continue;
            }
            if ($result->has($path)) {
                throw new StepFailed(Step::RenderPlaceholders, 'Collision entre '.$path.' et un fichier rendu.');
            }
            $result->add($path, $file);
        }

        return $result;
    }
}
