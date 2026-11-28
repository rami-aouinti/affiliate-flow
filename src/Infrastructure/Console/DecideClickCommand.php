<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Application\Revenue\SettlementService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:click:decide', description: 'Record trusted operator validation and settle a synthetic click')]
final class DecideClickCommand extends Command
{
    public function __construct(private readonly SettlementService $settlement)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('click', InputArgument::REQUIRED);
        $this->addArgument('decision', InputArgument::REQUIRED, 'accept or reject');
        $this->addArgument('reason', InputArgument::REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $decision = (string) $input->getArgument('decision');
        if (!in_array($decision, ['accept', 'reject'], true)) {
            return Command::INVALID;
        }

        $status = $this->settlement->decide((string) $input->getArgument('click'), 'accept' === $decision, (string) $input->getArgument('reason'));
        $output->writeln('Click status: '.$status);

        return Command::SUCCESS;
    }
}
