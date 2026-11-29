<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Application\Catalog\FeedSources;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:feeds:schedule', description: 'Queue due remote merchant feeds')]
final class RunFeedSchedulesCommand extends Command
{
    public function __construct(private readonly FeedSources $sources)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = 0;
        while ($count < 2 && $this->sources->runOne()) {
            ++$count;
        }

        $output->writeln('Scheduled sources processed: '.$count);

        return Command::SUCCESS;
    }
}
