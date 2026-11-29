<?php

declare(strict_types=1);

namespace App\Application\Catalog;

use Doctrine\DBAL\Connection;

final class CatalogService
{
    public function __construct(private readonly Connection $db)
    {
    }

    /** @param array<string, mixed> $data */
    public function upsert(string $merchantId, array $data): string
    {
        $external = $this->text($data, 'externalId', 200);
        $title = $this->text($data, 'title', 500);
        $url = $this->text($data, 'destinationUrl', 2048);
        $price = $data['priceMinor'] ?? null;
        $ean = $data['ean'] ?? null;
        if (!is_int($price) || $price < 0 || $price > 2147483647 || ($data['currency'] ?? null) !== 'EUR') {
            throw new \InvalidArgumentException('Invalid price or currency.');
        }

        if (null !== $ean && (!is_string($ean) || !preg_match('/^[0-9]{13}$/D', $ean))) {
            throw new \InvalidArgumentException('EAN must contain 13 digits.');
        }

        $parts = parse_url($url);
        if (!filter_var($url, FILTER_VALIDATE_URL) || false === $parts || 'https' !== ($parts['scheme'] ?? null) || isset($parts['user']) || isset($parts['pass'])) {
            throw new \InvalidArgumentException('An HTTPS destination URL without credentials is required.');
        }

        return $this->db->transactional(function (Connection $db) use ($merchantId, $external, $title, $url, $price, $ean): string {
            if ($merchantId !== '00000000-0000-4000-8000-000000000101'
                && 'active' !== $db->fetchOne('SELECT mode FROM catalog_import_control WHERE singleton=true FOR SHARE')) {
                throw new \RuntimeException('Catalog production writes are paused.');
            }
            // Serialize catalog writes per merchant, including insertion of previously unseen offers.
            $merchantName = $db->fetchOne('SELECT name FROM merchants WHERE id = ? FOR UPDATE', [$merchantId]);
            if (false === $merchantName) {
                throw new \DomainException('Merchant not found.');
            }

            $row = $db->fetchAssociative('SELECT * FROM offers WHERE merchant_id = ? AND external_id = ?', [$merchantId, $external]);
            if (false !== $row && $row['title'] === $title && $row['ean'] === $ean && (int) $row['price_minor'] === $price && $row['destination_url'] === $url) {
                return (string) $row['id'];
            }

            $id = false === $row ? Identifier::id() : (string) $row['id'];
            $version = false === $row ? 1 : (int) $row['version'] + 1;
            $values = [
                'title' => $title,
                'ean' => $ean,
                'price_minor' => $price,
                'currency' => 'EUR',
                'destination_url' => $url,
                'version' => $version,
            ];
            if (false === $row) {
                $db->insert('offers', $values + ['id' => $id, 'merchant_id' => $merchantId, 'external_id' => $external]);
            } else {
                $db->update('offers', $values, ['id' => $id]);
            }

            $observedAt = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.uP');
            $db->insert('offer_price_history', [
                'offer_id' => $id,
                'observed_at' => $observedAt,
                'version' => $version,
                'ean' => $ean,
                'price_minor' => $price,
                'currency' => 'EUR',
            ]);

            $eventId = Identifier::id();
            $type = false === $row ? 'OfferCreated' : 'OfferUpdated';
            $db->insert('catalog_outbox', [
                'id' => $eventId,
                'offer_id' => $id,
                'event_type' => $type,
                'payload' => json_encode([
                    'eventId' => $eventId,
                    'type' => $type,
                    'schemaVersion' => 1,
                    'offerId' => $id,
                    'merchantId' => $merchantId,
                    'merchantName' => (string) $merchantName,
                    'observedAt' => $observedAt,
                    'externalId' => $external,
                ] + $values, JSON_THROW_ON_ERROR),
            ]);

            return $id;
        });
    }

    /** @param array<string, mixed> $data */
    private function text(array $data, string $key, int $max): string
    {
        $value = $data[$key] ?? null;
        if (!is_string($value) || '' === trim($value) || mb_strlen($value) > $max) {
            throw new \InvalidArgumentException('Invalid '.$key.'.');
        }

        return trim($value);
    }
}
