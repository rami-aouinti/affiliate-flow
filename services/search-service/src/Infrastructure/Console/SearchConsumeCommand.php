<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Infrastructure\Messaging\SearchConsumer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:search:consume')]
final class SearchConsumeCommand extends Command
{
    public function __construct(private readonly SearchConsumer $consumer)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum messages; zero declares queue only', '100');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000]]);
        if (false === $limit) {
            return Command::INVALID;
        }

        $result = $this->consumer->consume($limit);
        $output->writeln(json_encode($result, JSON_THROW_ON_ERROR));

        return $result['failed'] > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}
