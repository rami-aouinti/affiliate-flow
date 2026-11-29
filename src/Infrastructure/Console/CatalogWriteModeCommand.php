<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:catalog:write-mode', description: 'Inspect or pause legacy catalog writes')]
final class CatalogWriteModeCommand extends Command
{
    public function __construct(private readonly Connection $db)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('mode', InputArgument::OPTIONAL, 'status, legacy or paused', 'status');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $mode = $input->getArgument('mode');
        if (!in_array($mode, ['status', 'legacy', 'paused'], true)) {
            return Command::INVALID;
        }

        $current = $this->db->transactional(function (Connection $db) use ($mode): string {
            if ('status' !== $mode) {
                $db->executeStatement("SET LOCAL lock_timeout = '10s'");
                $db->executeStatement('UPDATE catalog_write_control SET mode = ? WHERE singleton = true', [$mode]);
            }

            return (string) $db->fetchOne('SELECT mode FROM catalog_write_control WHERE singleton = true');
        });
        if (!in_array($current, ['legacy', 'paused'], true)) {
            return Command::FAILURE;
        }
        $output->writeln('Catalog write mode: '.$current);

        return Command::SUCCESS;
    }
}
