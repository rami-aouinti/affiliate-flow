<?php

declare(strict_types=1);

namespace App\Application\Webhook;

use App\Application\Partners\PartnerService;
use App\Infrastructure\Messaging\WebhookTransport;
use Doctrine\DBAL\Connection;

final class Webhooks
{
    public function __construct(private readonly Connection $db, private readonly WebhookTransport $transport)
    {
    }

    /** @return array{id:string,secret:string} */
    public function create(string $merchant, string $url): array
    {
        $this->transport->validate($url);

        return $this->db->transactional(function (Connection $db) use ($merchant, $url): array {
            $db->fetchOne('SELECT id FROM merchants WHERE id = ? FOR UPDATE', [$merchant]);
            if ((int) $db->fetchOne('SELECT count(*) FROM webhook_endpoints WHERE merchant_id = ?', [$merchant]) >= 10) {
                throw new \InvalidArgumentException('Maximum ten endpoints.');
            }

            $id = PartnerService::id();
            $secret = bin2hex(random_bytes(32));
            $db->insert('webhook_endpoints', ['id' => $id, 'merchant_id' => $merchant, 'url' => $url, 'secret' => $secret]);

            return ['id' => $id, 'secret' => $secret];
        });
    }

    /** @return array{endpoints:list<array<string,mixed>>,deliveries:list<array<string,mixed>>} */
    public function history(string $merchant): array
    {
        return [
            'endpoints' => $this->db->fetchAllAssociative('SELECT id,url,enabled,created_at FROM webhook_endpoints WHERE merchant_id = ? ORDER BY created_at DESC', [$merchant]),
            'deliveries' => $this->db->fetchAllAssociative('SELECT d.id,d.endpoint_id,d.event_id,d.status,d.attempts,d.next_attempt_at,d.last_http_status,d.last_error,d.delivered_at FROM webhook_deliveries d JOIN webhook_endpoints e ON e.id = d.endpoint_id WHERE e.merchant_id = ? ORDER BY d.created_at DESC,d.id LIMIT 100', [$merchant]),
        ];
    }

    public function pause(string $merchant, string $id): bool
    {
        return 1 === (int) $this->db->executeStatement('UPDATE webhook_endpoints SET enabled = false WHERE merchant_id = ? AND id = ?', [$merchant, $id]);
    }

    /** @param array<string,mixed> $payload */
    public function enqueue(string $merchant, string $eventId, array $payload): void
    {
        foreach ($this->db->fetchFirstColumn('SELECT id FROM webhook_endpoints WHERE merchant_id = ? AND enabled', [$merchant]) as $endpoint) {
            $this->db->executeStatement('INSERT INTO webhook_deliveries (id,endpoint_id,event_id,body) VALUES (?,?,?,?) ON CONFLICT (endpoint_id,event_id) DO NOTHING', [PartnerService::id(), $endpoint, $eventId, json_encode($payload, JSON_THROW_ON_ERROR)]);
        }
    }

    public function deliverOne(): bool
    {
        return $this->db->transactional(function (Connection $db): bool {
            $row = $db->fetchAssociative("SELECT d.*,e.url,e.secret FROM webhook_deliveries d JOIN webhook_endpoints e ON e.id = d.endpoint_id WHERE d.status = 'pending' AND d.next_attempt_at <= now() AND e.enabled ORDER BY d.next_attempt_at,d.id LIMIT 1 FOR UPDATE OF d SKIP LOCKED");
            if (false === $row) {
                return false;
            }

            $code = null;
            $error = null;
            $attempt = (int) $row['attempts'] + 1;
            try {
                $code = $this->transport->send((string) $row['url'], (string) $row['secret'], (string) $row['id'], (string) $row['body']);
                if ($code < 200 || $code >= 300) {
                    $error = 'Non-success HTTP status.';
                }
            } catch (\Exception) {
                $error = 'Transport or endpoint policy failure.';
            }

            if (null === $error) {
                $db->executeStatement("UPDATE webhook_deliveries SET attempts = ?, status = 'delivered', last_http_status = ?, last_error = NULL, delivered_at = now() WHERE id = ?", [$attempt, $code, $row['id']]);
            } else {
                $delay = [30, 120, 600, 3600, 3600][$attempt - 1] ?? 3600;
                $db->executeStatement("UPDATE webhook_deliveries SET attempts = ?, status = ?, last_http_status = ?, last_error = ?, next_attempt_at = now() + interval '1 second' * ? WHERE id = ?", [$attempt, $attempt >= 5 ? 'dead' : 'pending', $code, $error, $delay, $row['id']]);
            }

            return true;
        });
    }
}
