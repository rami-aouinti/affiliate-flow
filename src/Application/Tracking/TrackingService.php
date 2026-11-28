<?php

declare(strict_types=1);

namespace App\Application\Tracking;

use App\Application\Partners\PartnerService;
use Doctrine\DBAL\Connection;

final class TrackingService
{
    public function __construct(
        private readonly Connection $db,
        private readonly LinkSigner $signer,
    ) {
    }

    public function approveHost(string $merchantId, string $host): void
    {
        $host = strtolower($host);
        if (!DestinationPolicy::validHost($host)) {
            throw new \InvalidArgumentException('Invalid redirect host.');
        }

        $this->db->executeStatement('INSERT INTO merchant_redirect_hosts (merchant_id, host) VALUES (?, ?) ON CONFLICT DO NOTHING', [$merchantId, $host]);
    }

    /** @return array{id: string, path: string, expiresAt: string} */
    public function createLink(string $publisherId, string $offerId, string $campaignId): array
    {
        $row = $this->db->fetchAssociative(
            "SELECT o.merchant_id, o.destination_url FROM offers o JOIN campaigns c ON c.merchant_id = o.merchant_id
             WHERE o.id = ? AND c.id = ? AND c.status = 'active' AND c.balance_minor >= c.cpc_minor",
            [$offerId, $campaignId],
        );
        if (false === $row || !$this->approved((string) $row['merchant_id'], (string) $row['destination_url'])) {
            throw new \DomainException('Eligible offer and campaign not found.');
        }

        $id = PartnerService::id();
        $expires = new \DateTimeImmutable('+7 days', new \DateTimeZone('UTC'));
        $this->db->insert('tracking_links', [
            'id' => $id,
            'publisher_id' => $publisherId,
            'offer_id' => $offerId,
            'campaign_id' => $campaignId,
            'expires_at' => $expires->format(DATE_ATOM),
        ]);

        return ['id' => $id, 'path' => '/r/'.$this->signer->sign($id), 'expiresAt' => $expires->format(DATE_ATOM)];
    }

    /** @return array{clickId: string, destination: string} */
    public function record(string $token): array
    {
        $id = $this->signer->verify($token);
        if (null === $id) {
            throw new \DomainException('Tracking link unavailable.');
        }

        return $this->db->transactional(function (Connection $db) use ($id): array {
            $row = $db->fetchAssociative(
                "SELECT l.publisher_id, l.offer_id, l.campaign_id, o.merchant_id, o.destination_url,
                 c.cpc_minor, c.publisher_minor, c.currency
                 FROM tracking_links l JOIN offers o ON o.id = l.offer_id
                 JOIN campaigns c ON c.id = l.campaign_id AND c.merchant_id = o.merchant_id
                 WHERE l.id = ? AND l.expires_at > now() AND c.status = 'active'
                 AND c.balance_minor >= c.cpc_minor",
                [$id],
            );
            if (false === $row || !$this->approved((string) $row['merchant_id'], (string) $row['destination_url'])) {
                throw new \DomainException('Tracking link unavailable.');
            }

            $clickId = PartnerService::id();
            $eventId = PartnerService::id();
            $data = [
                'publisher_id' => $row['publisher_id'],
                'offer_id' => $row['offer_id'],
                'campaign_id' => $row['campaign_id'],
                'merchant_id' => $row['merchant_id'],
                'cpc_minor' => (int) $row['cpc_minor'],
                'publisher_minor' => (int) $row['publisher_minor'],
                'currency' => $row['currency'],
            ];
            $db->insert('clicks', $data + ['id' => $clickId, 'tracking_link_id' => $id]);
            $db->insert('tracking_outbox', [
                'id' => $eventId,
                'click_id' => $clickId,
                'event_type' => 'ClickRecorded',
                'payload' => json_encode([
                    'eventId' => $eventId,
                    'type' => 'ClickRecorded',
                    'schemaVersion' => 1,
                    'clickId' => $clickId,
                    'trackingLinkId' => $id,
                    'recordedAt' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(DATE_ATOM),
                ] + $data, JSON_THROW_ON_ERROR),
            ]);

            return ['clickId' => $clickId, 'destination' => (string) $row['destination_url']];
        });
    }

    private function approved(string $merchant, string $url): bool
    {
        $host = DestinationPolicy::host($url);

        return null !== $host && false !== $this->db->fetchOne('SELECT host FROM merchant_redirect_hosts WHERE merchant_id = ? AND host = ?', [$merchant, $host]);
    }
}
