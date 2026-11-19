<?php

namespace App\Command;

use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:purger-comptes', description: 'Efface définitivement les comptes supprimés depuis plus de 2 jours.')]
class PurgerComptesCommand extends Command
{
    public function __construct(private readonly UserRepository $userRepository)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $nb = $this->userRepository->purgerComptesSupprimes();
        $output->writeln($nb.' compte(s) effacé(s) définitivement.');

        return Command::SUCCESS;
    }
}
