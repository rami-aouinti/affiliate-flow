<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Application\Fraud\FraudProcessor;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:fraud:process', description: 'Assess pending synthetic clicks and settle accepted clicks')]
final class ProcessFraudCommand extends Command
{
    public function __construct(private readonly FraudProcessor $processor)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum pending clicks', '100');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
        if (false === $limit) {
            return Command::INVALID;
        }

        $output->writeln(json_encode($this->processor->process($limit), JSON_THROW_ON_ERROR));

        return Command::SUCCESS;
    }
}
