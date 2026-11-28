<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Infrastructure\Messaging\SearchConsumer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:search:consume', description: 'Project catalog events from RabbitMQ')]
final class ConsumeSearchCommand extends Command
{
    public function __construct(private readonly SearchConsumer $consumer)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum messages', '100');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = (int) $input->getOption('limit');
        if ($limit < 1 || $limit > 10000) {
            return Command::INVALID;
        }

        $result = $this->consumer->consume($limit);
        $output->writeln(sprintf('Processed: %d; duplicates: %d; failed: %d', $result['processed'], $result['duplicates'], $result['failed']));

        return 0 === $result['failed'] ? Command::SUCCESS : Command::FAILURE;
    }
}
