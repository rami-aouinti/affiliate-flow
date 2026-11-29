<?php

declare(strict_types=1);

namespace App\Application\Search;

use Doctrine\DBAL\Connection;

final class ProductComparison
{
    public function __construct(private readonly Connection $db)
    {
    }

    /** @return array<string, mixed> */
    public function compare(string $ean): array
    {
        $items = $this->db->fetchAllAssociative(
            'SELECT DISTINCT ON (s.merchant_id) s.offer_id, s.merchant_id, m.name AS merchant_name, s.title, s.ean, s.price_minor, s.currency, s.version
             FROM search_offers s JOIN merchants m ON m.id = s.merchant_id WHERE s.ean = ?
             ORDER BY s.merchant_id, s.price_minor, s.offer_id',
            [$ean],
        );
        usort($items, static fn (array $a, array $b): int => [(int) $a['price_minor'], (string) $a['offer_id']] <=> [(int) $b['price_minor'], (string) $b['offer_id']]);
        $prices = array_map(static fn (array $row): int => (int) $row['price_minor'], $items);

        return [
            'ean' => $ean,
            'currency' => 'EUR',
            'merchantCount' => count($items),
            'minPriceMinor' => [] === $prices ? null : min($prices),
            'maxPriceMinor' => [] === $prices ? null : max($prices),
            'items' => array_slice($items, 0, 100),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function history(string $ean): array
    {
        return $this->db->fetchAllAssociative(
            'SELECT h.offer_id, o.merchant_id, m.name AS merchant_name, h.version, h.price_minor, h.currency, h.observed_at
             FROM offer_price_history h JOIN offers o ON o.id = h.offer_id JOIN merchants m ON m.id = o.merchant_id
             WHERE h.ean = ? AND h.observed_at >= now() - interval \'90 days\'
             ORDER BY h.observed_at DESC, h.offer_id, h.version DESC LIMIT 500',
            [$ean],
        );
    }
}
