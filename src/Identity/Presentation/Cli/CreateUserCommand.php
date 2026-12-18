<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Cli;

use App\Identity\Application\Command\RegisterUser;
use App\Identity\Application\Command\RegisterUserHandler;
use App\Shared\Domain\Exception\DomainException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'symi:user:create', description: 'Crée un compte utilisateur (option --admin pour un administrateur).')]
final class CreateUserCommand extends Command
{
    public function __construct(private readonly RegisterUserHandler $registerUser)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Adresse e-mail')
            ->addOption('admin', null, InputOption::VALUE_NONE, 'Accorde le rôle administrateur');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $password = $io->askQuestion((new Question('Mot de passe (12 caractères minimum)'))->setHidden(true));
        try {
            $id = ($this->registerUser)(new RegisterUser((string) $input->getArgument('email'), (string) $password, (bool) $input->getOption('admin')));
        } catch (DomainException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }
        $io->success(\sprintf('Utilisateur créé (%s).', $id));

        return Command::SUCCESS;
    }
}
