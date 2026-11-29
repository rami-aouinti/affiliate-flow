<?php

declare(strict_types=1);

namespace App\Application\Search;

use Doctrine\DBAL\Connection;

final class SearchProjection
{
    public function __construct(private readonly Connection $db)
    {
    }

    /** @param array<string, mixed> $event */
    public function apply(array $event): bool
    {
        foreach (['eventId', 'offerId', 'merchantId'] as $field) {
            if (!is_string($event[$field] ?? null) || !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD', $event[$field])) {
                throw new \InvalidArgumentException('Invalid event identifier.');
            }
        }

        if (!in_array($event['type'] ?? null, ['OfferCreated', 'OfferUpdated'], true)
            || 1 !== ($event['schemaVersion'] ?? null)
            || !is_int($event['version'] ?? null) || $event['version'] < 1 || $event['version'] > 2147483647
            || !is_int($event['price_minor'] ?? null) || $event['price_minor'] < 0 || $event['price_minor'] > 2147483647
            || 'EUR' !== ($event['currency'] ?? null)
            || !is_string($event['title'] ?? null) || '' === trim($event['title']) || mb_strlen($event['title']) > 500
            || (null !== ($event['ean'] ?? null) && (!is_string($event['ean']) || !preg_match('/^[0-9]{13}$/D', $event['ean'])))
        ) {
            throw new \InvalidArgumentException('Invalid catalog event.');
        }

        return $this->db->transactional(function (Connection $db) use ($event): bool {
            $inserted = $db->executeStatement(
                'INSERT INTO search_inbox (event_id) VALUES (?) ON CONFLICT DO NOTHING',
                [$event['eventId']],
            );
            if (0 === (int) $inserted) {
                return false;
            }

            $db->executeStatement(
                'INSERT INTO search_offers (offer_id, merchant_id, title, ean, price_minor, currency, version)
                 VALUES (?, ?, ?, ?, ?, ?, ?)
                 ON CONFLICT (offer_id) DO UPDATE SET title = EXCLUDED.title, ean = EXCLUDED.ean,
                 price_minor = EXCLUDED.price_minor, currency = EXCLUDED.currency, version = EXCLUDED.version
                 WHERE search_offers.version < EXCLUDED.version',
                [$event['offerId'], $event['merchantId'], $event['title'], $event['ean'] ?? null, $event['price_minor'], $event['currency'], $event['version']],
            );

            $db->executeStatement(
                'INSERT INTO search_index_pending (offer_id) VALUES (?) ON CONFLICT (offer_id) DO UPDATE SET queued_at = now()',
                [$event['offerId']],
            );

            return true;
        });
    }
}
