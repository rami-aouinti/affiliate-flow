<?php

declare(strict_types=1);

namespace App\Application\Search;

use Doctrine\DBAL\Connection;
use AffiliateFlow\Core\EventIdentifier;

final class SearchProjection
{
    public function __construct(private readonly Connection $db)
    {
    }

    /** @param array<string, mixed> $event */
    public function apply(array $event): bool
    {
        foreach (['eventId', 'offerId', 'merchantId'] as $field) {
            if (!EventIdentifier::valid($event[$field] ?? null)) {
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
            $observed = $event['observedAt'] ?? null;
            if (null !== $observed && (!is_string($observed) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/D', $observed))) {
                throw new \InvalidArgumentException('Invalid observation timestamp.');
            }

            $db->executeStatement('INSERT INTO search_price_history (offer_id,version,merchant_id,ean,price_minor,currency,observed_at) VALUES (?,?,?,?,?,?,?) ON CONFLICT (offer_id,version) DO UPDATE SET observed_at = EXCLUDED.observed_at WHERE search_price_history.observed_at IS NULL AND EXCLUDED.observed_at IS NOT NULL', [$event['offerId'], $event['version'], $event['merchantId'], $event['ean'] ?? null, $event['price_minor'], $event['currency'], $observed]);
            $name = $event['merchantName'] ?? null;
            if (is_string($name) && '' !== trim($name) && mb_strlen($name) <= 500) {
                $db->executeStatement('INSERT INTO search_merchant_names (merchant_id,name) VALUES (?,?) ON CONFLICT (merchant_id) DO NOTHING', [$event['merchantId'], $name]);
            }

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

            $db->executeStatement('INSERT INTO search_index_pending (offer_id) VALUES (?) ON CONFLICT (offer_id) DO UPDATE SET queued_at = now()', [$event['offerId']]);

            return true;
        });
    }
}
