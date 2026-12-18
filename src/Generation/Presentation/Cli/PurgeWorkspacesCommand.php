<?php

declare(strict_types=1);

namespace App\Generation\Presentation\Cli;

use DateTimeImmutable;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Supprime les répertoires de génération anciens (archives comprises). À planifier (cron).
 */
#[AsCommand(name: 'symi:workspace:purge', description: 'Supprime les espaces de génération plus anciens que la durée donnée.')]
final class PurgeWorkspacesCommand extends Command
{
    public function __construct(#[Autowire('%symi.workspace_dir%')] private readonly string $workspaceDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('older-than', null, InputOption::VALUE_REQUIRED, 'Âge minimal (format relatif PHP)', '24 hours');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = (new DateTimeImmutable())->modify('-'.$input->getOption('older-than'))->getTimestamp();
        $removed = 0;
        foreach (glob(rtrim($this->workspaceDir, '/').'/*', \GLOB_ONLYDIR) ?: [] as $directory) {
            if (preg_match('/^[0-9a-f-]{36}$/', basename($directory)) && filemtime($directory) < $limit) {
                (new Filesystem())->remove($directory);
                ++$removed;
            }
        }
        (new SymfonyStyle($input, $output))->success(\sprintf('%d espace(s) supprimé(s).', $removed));

        return Command::SUCCESS;
    }
}
