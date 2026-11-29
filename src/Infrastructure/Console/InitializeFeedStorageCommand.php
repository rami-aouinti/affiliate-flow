<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Infrastructure\Import\FeedObjectStorage;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:feeds:storage:init', description: 'Initialize the configured S3 feed bucket')]
final class InitializeFeedStorageCommand extends Command
{
    public function __construct(private readonly FeedObjectStorage $storage)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->storage->initialize();
        $output->writeln('Feed bucket ready.');

        return Command::SUCCESS;
    }
}
