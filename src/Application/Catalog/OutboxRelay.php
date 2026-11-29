<?php

declare(strict_types=1);

namespace App\Application\Catalog;

use App\Infrastructure\Messaging\CatalogPublisher;
use Doctrine\DBAL\Connection;

final class OutboxRelay
{
    public function __construct(
        private readonly Connection $db,
        private readonly CatalogPublisher $publisher,
    ) {
    }

    public function publishPending(int $limit): int
    {
        $count = 0;
        while ($count < $limit) {
            $published = $this->db->transactional(function (Connection $db): bool {
                if ('legacy' !== $db->fetchOne('SELECT mode FROM catalog_write_control WHERE singleton=true FOR SHARE')) {
                    return false;
                }

                $row = $db->fetchAssociative(
                    'SELECT id, event_type, payload FROM catalog_outbox WHERE published_at IS NULL ORDER BY created_at, id LIMIT 1 FOR UPDATE SKIP LOCKED',
                );
                if (false === $row) {
                    return false;
                }

                $this->publisher->publish((string) $row['id'], (string) $row['event_type'], (string) $row['payload']);
                $db->executeStatement('UPDATE catalog_outbox SET published_at = now() WHERE id = ?', [$row['id']]);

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
