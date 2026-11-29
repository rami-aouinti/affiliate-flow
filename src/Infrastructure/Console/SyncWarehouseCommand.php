<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Infrastructure\Analytics\ClickHouse;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:warehouse:sync')]
final class SyncWarehouseCommand extends Command
{
    public function __construct(private readonly Connection $db, private readonly ClickHouse $warehouse)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->warehouse->enabled()) {
            return Command::SUCCESS;
        }

        $this->warehouse->initialize();
        $count = $this->db->transactional(function (Connection $db): int {
            $db->executeStatement('SELECT pg_advisory_xact_lock(781801)');
            $rows = $db->fetchAllAssociative("SELECT e.id, e.event_type, e.payload, to_char(e.created_at AT TIME ZONE 'UTC', 'YYYY-MM-DD HH24:MI:SS.US') AS occurred_at FROM (SELECT id, event_type, payload, created_at FROM tracking_outbox UNION ALL SELECT id, event_type, payload, created_at FROM revenue_outbox) e LEFT JOIN warehouse_delivery d ON d.event_id = e.id WHERE d.event_id IS NULL ORDER BY e.created_at, e.id LIMIT 500");
            if ([] === $rows) {
                return 0;
            }

            $lines = [];
            foreach ($rows as $row) {
                $lines[] = json_encode(['event_id' => $row['id'], 'event_type' => $row['event_type'], 'occurred_at' => $row['occurred_at'], 'payload' => $row['payload']], JSON_THROW_ON_ERROR);
            }

            $this->warehouse->query("INSERT INTO affiliate_events FORMAT JSONEachRow\n".implode("\n", $lines));
            foreach ($rows as $row) {
                $db->executeStatement('INSERT INTO warehouse_delivery (event_id) VALUES (?) ON CONFLICT DO NOTHING', [$row['id']]);
            }

            return count($rows);
        });
        $output->writeln('Warehouse events synchronized: '.$count);

        return Command::SUCCESS;
    }
}
