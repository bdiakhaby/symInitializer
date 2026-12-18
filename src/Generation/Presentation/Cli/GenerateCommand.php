<?php

declare(strict_types=1);

namespace App\Generation\Presentation\Cli;

use App\Catalog\Application\Query\GetStarterVersionHandler;
use App\Generation\Application\Engine\ProjectGenerator;
use App\Generation\Application\Engine\StepFailed;
use App\Generation\Application\Engine\StepListener;
use App\Generation\Domain\Model\CommitMode;
use App\Generation\Domain\Model\GenerationRequest;
use App\Generation\Domain\Model\ProjectSettings;
use App\Generation\Domain\Model\Step;
use App\Shared\Domain\Exception\DomainException;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Accès en ligne de commande au moteur (mode A), indépendant de l'interface web.
 * Utilisé par la CI des starters et pour vérifier la reproductibilité (AC-18).
 */
#[AsCommand(name: 'symi:generate', description: 'Génère un projet à partir d\'un starter dans un répertoire local (mode A).')]
final class GenerateCommand extends Command
{
    public function __construct(private readonly GetStarterVersionHandler $starters, private readonly ProjectGenerator $generator)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('starter', InputArgument::REQUIRED, 'Identifiant du starter (ex. symfony-twig)')
            ->addArgument('output', InputArgument::REQUIRED, 'Répertoire de sortie (créé s\'il n\'existe pas ; le sous-dossier du projet ne doit pas exister)')
            ->addOption('starter-version', null, InputOption::VALUE_REQUIRED, 'Version du starter (défaut : la dernière)')
            ->addOption('name', null, InputOption::VALUE_REQUIRED, 'Nom du projet', 'demo-app')
            ->addOption('vendor', null, InputOption::VALUE_REQUIRED, 'Vendor Composer', 'acme')
            ->addOption('description', null, InputOption::VALUE_REQUIRED, 'Description', 'Projet généré par symInitializer.')
            ->addOption('repository', null, InputOption::VALUE_REQUIRED, 'Nom du dépôt (défaut : nom du projet)')
            ->addOption('option', 'o', InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Option technique clé=valeur (répétable)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $options = [];
        foreach ((array) $input->getOption('option') as $pair) {
            [$key, $value] = array_pad(explode('=', (string) $pair, 2), 2, '');
            $options[$key] = $value;
        }
        try {
            $starter = ($this->starters)((string) $input->getArgument('starter'), $input->getOption('starter-version'));
            $name = (string) $input->getOption('name');
            $request = new GenerationRequest(
                $starter->starterId,
                $starter->version,
                new ProjectSettings($name, (string) $input->getOption('description'), (string) $input->getOption('vendor'), (string) ($input->getOption('repository') ?? $name)),
                $starter->resolveOptions($options),
                CommitMode::LocalOnly,
            );
            $outputDirectory = (string) $input->getArgument('output');
            if (!is_dir($outputDirectory) && !mkdir($outputDirectory, 0o755, true)) {
                throw new RuntimeException('Impossible de créer '.$outputDirectory);
            }
            $outcome = $this->generator->generate($starter, $request, $outputDirectory, new class($io) implements StepListener {
                public function __construct(private readonly SymfonyStyle $io)
                {
                }

                public function started(Step $step): void
                {
                }

                public function completed(Step $step, string $message = '', bool $warning = false): void
                {
                    $this->io->writeln(\sprintf(' %s <info>%s</info> %s', $warning ? '<comment>!</comment>' : '✓', $step->label(), $message));
                }

                public function skipped(Step $step, string $message): void
                {
                }
            });
        } catch (StepFailed $e) {
            $io->error(\sprintf('%s : %s', $e->step->label(), $e->getMessage()));

            return Command::FAILURE;
        } catch (DomainException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        foreach ($outcome->warnings as $warning) {
            $io->warning($warning);
        }
        foreach ($outcome->projects as $project) {
            $io->writeln(\sprintf('Projet : %s (empreinte %s, commit %s)', $project->directory, $project->fingerprint, $project->commit));
        }
        $io->success('Empreinte globale : '.$outcome->fingerprint());

        return Command::SUCCESS;
    }
}
