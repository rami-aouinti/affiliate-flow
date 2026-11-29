<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Application\Catalog\FeedJobs;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:feeds:process', description: 'Process up to five queued merchant feeds')]
final class ProcessFeedsCommand extends Command
{
    public function __construct(private readonly FeedJobs $jobs)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = 0;
        while ($count < 5 && $this->jobs->processOne()) {
            ++$count;
        }

        $output->writeln('Feed jobs processed: '.$count);

        return Command::SUCCESS;
    }
}
