<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Application\Tracking\TrackingService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:tracking:approve-host', description: 'Approve a verified merchant redirect host (trusted operator only)')]
final class ApproveRedirectHostCommand extends Command
{
    public function __construct(private readonly TrackingService $tracking)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('merchant', InputArgument::REQUIRED);
        $this->addArgument('host', InputArgument::REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->tracking->approveHost((string) $input->getArgument('merchant'), (string) $input->getArgument('host'));
        $output->writeln('Host approved.');

        return Command::SUCCESS;
    }
}
