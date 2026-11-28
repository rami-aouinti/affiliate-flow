<?php

declare(strict_types=1);

namespace App\Application\Reporting;

use App\Infrastructure\Messaging\ReportingPublisher;
use Doctrine\DBAL\Connection;

final class ReportingRelay
{
    public function __construct(
        private readonly Connection $db,
        private readonly ReportingPublisher $publisher,
    ) {
    }

    public function publishPending(int $limit): int
    {
        $count = $this->publishTable('tracking_outbox', $limit);

        return $count + $this->publishTable('revenue_outbox', $limit - $count);
    }

    private function publishTable(string $table, int $limit): int
    {
        $count = 0;
        while ($count < $limit) {
            $published = $this->db->transactional(function (Connection $db) use ($table): bool {
                $row = $db->fetchAssociative(
                    'SELECT id, event_type, payload FROM '.$table.' WHERE published_at IS NULL ORDER BY created_at, id LIMIT 1 FOR UPDATE SKIP LOCKED',
                );
                if (false === $row) {
                    return false;
                }

                $this->publisher->publish((string) $row['id'], (string) $row['event_type'], (string) $row['payload']);
                $db->executeStatement('UPDATE '.$table.' SET published_at = now() WHERE id = ?', [$row['id']]);

                return true;
            });
            if (!$published) {
                break;
            }

            ++$count;
        }

        return $count;
    }
}
