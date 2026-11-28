<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Application\Catalog\CatalogService;
use App\Infrastructure\Import\FeedReader;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:catalog:import', description: 'Import trusted local CSV, JSON or XML offer feed')]
final class ImportCatalogCommand extends Command
{
    public function __construct(
        private readonly CatalogService $catalog,
        private readonly FeedReader $reader,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('merchant', InputArgument::REQUIRED);
        $this->addArgument('file', InputArgument::REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $merchant = (string) $input->getArgument('merchant');
        $accepted = 0;
        $rejected = 0;
        try {
            foreach ($this->reader->read((string) $input->getArgument('file')) as $row) {
                try {
                    $this->catalog->upsert($merchant, $row);
                    ++$accepted;
                } catch (\InvalidArgumentException) {
                    ++$rejected;
                    $output->writeln('Rejected record '.($accepted + $rejected));
                }
            }
        } catch (\InvalidArgumentException | \JsonException $exception) {
            $output->writeln($exception->getMessage());

            return Command::FAILURE;
        }

        $output->writeln(sprintf('Accepted: %d; rejected: %d', $accepted, $rejected));

        return 0 === $rejected ? Command::SUCCESS : Command::FAILURE;
    }
}
