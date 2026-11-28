<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Partners\PartnerService;
use App\Domain\Campaign\CampaignAggregate;
use Doctrine\DBAL\Connection;

final class CampaignEventStore
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function load(string $id): CampaignAggregate
    {
        $aggregate = new CampaignAggregate();
        foreach ($this->db->iterateAssociative('SELECT * FROM campaign_events WHERE stream_id = ? ORDER BY stream_version', [$id]) as $row) {
            if (1 !== (int) $row['schema_version'] || $aggregate->version() + 1 !== (int) $row['stream_version']) {
                throw new \LogicException('Unsupported schema or stream gap.');
            }

            $payload = json_decode((string) $row['payload'], true, 64, JSON_THROW_ON_ERROR);
            if (!is_array($payload)) {
                throw new \LogicException('Invalid event payload.');
            }

            $aggregate->apply((string) $row['event_type'], $payload);
        }

        return $aggregate;
    }

    /** @param array<string, mixed> $payload */
    public function append(string $id, CampaignAggregate $aggregate, string $type, array $payload): void
    {
        $expected = $aggregate->version();
        $this->db->transactional(function (Connection $db) use ($id, $aggregate, $type, $payload, $expected): void {
            $count = $db->executeStatement(
                'UPDATE campaigns SET stream_version = stream_version + 1 WHERE id = ? AND stream_version = ?',
                [$id, $expected],
            );
            if (1 !== (int) $count) {
                throw new \LogicException('Campaign stream version conflict.');
            }

            $db->insert('campaign_events', [
                'event_id' => PartnerService::id(),
                'stream_id' => $id,
                'stream_version' => $expected + 1,
                'event_type' => $type,
                'schema_version' => 1,
                'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            ]);
            $next = clone $aggregate;
            $next->apply($type, $payload);
            $db->update('campaigns', ['balance_minor' => $next->balance(), 'status' => $next->status()], ['id' => $id]);
        });
    }
}
