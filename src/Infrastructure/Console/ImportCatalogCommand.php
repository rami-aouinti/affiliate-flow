<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Application\Catalog\CatalogService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:catalog:import', description: 'Import trusted local CSV offer feed')]
final class ImportCatalogCommand extends Command
{
    public function __construct(private readonly CatalogService $catalog)
    {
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
        $file = fopen((string) $input->getArgument('file'), 'rb');
        if (false === $file) {
            return Command::FAILURE;
        }

        $accepted = 0;
        $rejected = 0;
        try {
            $header = fgetcsv($file, 0, ',', '"', '');
            if (['externalId', 'title', 'ean', 'priceMinor', 'currency', 'destinationUrl'] !== $header) {
                $output->writeln('Invalid CSV header.');

                return Command::FAILURE;
            }

            while (false !== ($row = fgetcsv($file, 0, ',', '"', ''))) {
                try {
                    if (6 !== count($row) || !is_string($row[3]) || !ctype_digit($row[3])) {
                        throw new \InvalidArgumentException('Invalid CSV row.');
                    }

                    $this->catalog->upsert($merchant, [
                        'externalId' => $row[0],
                        'title' => $row[1],
                        'ean' => '' === $row[2] ? null : $row[2],
                        'priceMinor' => (int) $row[3],
                        'currency' => $row[4],
                        'destinationUrl' => $row[5],
                    ]);
                    ++$accepted;
                } catch (\InvalidArgumentException) {
                    ++$rejected;
                    $output->writeln('Rejected record '.($accepted + $rejected));
                }
            }
        } finally {
            fclose($file);
        }

        $output->writeln(sprintf('Accepted: %d; rejected: %d', $accepted, $rejected));

        return 0 === $rejected ? Command::SUCCESS : Command::FAILURE;
    }
}
