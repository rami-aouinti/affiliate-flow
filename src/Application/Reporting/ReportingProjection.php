<?php

declare(strict_types=1);

namespace App\Application\Reporting;

use Doctrine\DBAL\Connection;

final class ReportingProjection
{
    public function __construct(private readonly Connection $db)
    {
    }

    /** @param array<string, mixed> $event */
    public function apply(array $event): bool
    {
        $type = $event['type'] ?? null;
        $counter = match ($type) {
            'ClickRecorded' => 'recorded',
            'ClickValidated' => 'validated',
            'ClickRejected' => 'rejected',
            'ClickSettled' => 'settled',
            'SettlementRejected' => 'unfunded',
            default => throw new \InvalidArgumentException('Unknown reporting event.'),
        };
        $recorded = 'ClickRecorded' === $type;
        $ids = [];
        foreach (['merchant', 'publisher', 'campaign', 'offer'] as $name) {
            $ids[] = $this->uuid($event[$recorded ? $name.'_id' : $name.'Id'] ?? null);
        }

        $eventId = $this->uuid($event['eventId'] ?? null);
        $timestamp = $event[$recorded ? 'recordedAt' : 'occurredAt'] ?? null;
        if (1 !== ($event['schemaVersion'] ?? null) || !is_string($timestamp) || '' === $timestamp) {
            throw new \InvalidArgumentException('Invalid reporting envelope.');
        }

        $day = (new \DateTimeImmutable($timestamp))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d');
        $charge = $publisher = $platform = 0;
        if ('ClickSettled' === $type) {
            $charge = $this->amount($event['chargeMinor'] ?? null);
            $publisher = $this->amount($event['publisherMinor'] ?? null);
            $platform = $this->amount($event['platformMinor'] ?? null);
            if ($charge <= 0 || $charge !== $publisher + $platform || 'EUR' !== ($event['currency'] ?? null)) {
                throw new \InvalidArgumentException('Unbalanced settlement.');
            }
        }

        return $this->db->transactional(function (Connection $db) use ($eventId, $day, $ids, $counter, $charge, $publisher, $platform): bool {
            if (0 === (int) $db->executeStatement('INSERT INTO reporting_inbox (event_id) VALUES (?) ON CONFLICT DO NOTHING', [$eventId])) {
                return false;
            }

            $db->executeStatement(
                'INSERT INTO reporting_daily (day, merchant_id, publisher_id, campaign_id, offer_id, currency, '.$counter.', charge_minor, publisher_minor, platform_minor)
                 VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?)
                 ON CONFLICT (day, merchant_id, publisher_id, campaign_id, offer_id, currency) DO UPDATE SET
                 '.$counter.' = reporting_daily.'.$counter.' + 1,
                 charge_minor = reporting_daily.charge_minor + EXCLUDED.charge_minor,
                 publisher_minor = reporting_daily.publisher_minor + EXCLUDED.publisher_minor,
                 platform_minor = reporting_daily.platform_minor + EXCLUDED.platform_minor',
                array_merge([$day], $ids, ['EUR', $charge, $publisher, $platform]),
            );

            $db->insert('live_notifications', ['topic' => 'https://affiliateflow.local/merchant/'.$ids[0]]);
            $db->insert('live_notifications', ['topic' => 'https://affiliateflow.local/publisher/'.$ids[1]]);

            return true;
        });
    }

    private function uuid(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD', $value)) {
            throw new \InvalidArgumentException('Invalid reporting identifier.');
        }

        return $value;
    }

    private function amount(mixed $value): int
    {
        if (!is_int($value) || $value < 0 || $value > 2147483647) {
            throw new \InvalidArgumentException('Invalid amount.');
        }

        return $value;
    }
}
