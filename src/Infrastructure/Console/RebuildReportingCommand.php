<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Application\Reporting\ReportingProjection;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:reporting:rebuild', description: 'Rebuild reporting from retained tracking and revenue events; stop writers and consumers first')]
final class RebuildReportingCommand extends Command
{
    public function __construct(
        private readonly Connection $db,
        private readonly ReportingProjection $projection,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = $this->db->transactional(function (Connection $db): int {
            $db->executeStatement('LOCK TABLE tracking_outbox, revenue_outbox IN SHARE MODE');
            $db->executeStatement('TRUNCATE reporting_daily, reporting_inbox');
            $count = 0;
            foreach ($db->iterateAssociative('SELECT payload FROM tracking_outbox UNION ALL SELECT payload FROM revenue_outbox') as $row) {
                $event = json_decode((string) $row['payload'], true, 64, JSON_THROW_ON_ERROR);
                if (!is_array($event)) {
                    throw new \InvalidArgumentException('Invalid stored event.');
                }

                $this->projection->apply($event);
                ++$count;
            }

            return $count;
        });
        $output->writeln('Replayed: '.$count);

        return Command::SUCCESS;
    }
}
