<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:migrate', description: 'Apply versioned SQL migrations')]
final class MigrateCommand extends Command
{
    public function __construct(private readonly Connection $db)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->db->transactional(function (Connection $db) use ($output): void {
            $db->executeStatement('SELECT pg_advisory_xact_lock(470021)');
            $db->executeStatement('CREATE TABLE IF NOT EXISTS schema_migrations (version text PRIMARY KEY)');
            $files = glob(dirname(__DIR__, 3).'/migrations/*.sql') ?: [];
            sort($files);

            foreach ($files as $file) {
                $version = basename($file);
                if (false !== $db->fetchOne('SELECT version FROM schema_migrations WHERE version = ?', [$version])) {
                    continue;
                }

                $sql = file_get_contents($file);
                if (false === $sql) {
                    throw new \RuntimeException('Cannot read migration '.$version);
                }

                foreach (explode(';', $sql) as $statement) {
                    if ('' !== trim($statement)) {
                        $db->executeStatement($statement);
                    }
                }

                $db->insert('schema_migrations', ['version' => $version]);
                $output->writeln('Applied '.$version);
            }
        });

        return Command::SUCCESS;
    }
}
