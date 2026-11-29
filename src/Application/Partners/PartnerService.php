<?php

declare(strict_types=1);

namespace App\Application\Partners;

use App\Domain\Campaign\CampaignRules;
use App\Infrastructure\Persistence\CampaignEventStore;
use Doctrine\DBAL\Connection;

final class PartnerService
{
    public function __construct(private readonly Connection $db)
    {
    }

    public static function id(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 15) | 64);
        $bytes[8] = chr((ord($bytes[8]) & 63) | 128);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    public function createMerchant(string $name): string
    {
        $id = self::id();
        $this->db->insert('merchants', ['id' => $id, 'name' => $name]);

        return $id;
    }

    /** @return array{id: string, apiKey: string} */
    public function registerMerchant(string $name): array
    {
        $id = self::id();
        $key = bin2hex(random_bytes(32));
        $this->db->insert('merchants', ['id' => $id, 'name' => $name, 'key_hash' => hash('sha256', $key)]);

        return ['id' => $id, 'apiKey' => $key];
    }

    public function merchantId(string $key): ?string
    {
        $id = $this->db->fetchOne('SELECT id FROM merchants WHERE key_hash = ?', [hash('sha256', $key)]);

        return is_string($id) ? $id : null;
    }

    /** @return array{id: string, apiKey: string} */
    public function createPublisher(string $name): array
    {
        $id = self::id();
        $key = bin2hex(random_bytes(32));
        $this->db->insert('publishers', ['id' => $id, 'name' => $name, 'key_hash' => hash('sha256', $key)]);

        return ['id' => $id, 'apiKey' => $key];
    }

    public function publisherId(string $key): ?string
    {
        $id = $this->db->fetchOne('SELECT id FROM publishers WHERE key_hash = ?', [hash('sha256', $key)]);

        return is_string($id) ? $id : null;
    }

    public function rotateKey(string $id, string $oldKey): ?string
    {
        $key = bin2hex(random_bytes(32));
        $count = $this->db->executeStatement(
            'UPDATE publishers SET key_hash = ?, key_version = key_version + 1 WHERE id = ? AND key_hash = ?',
            [hash('sha256', $key), $id, hash('sha256', $oldKey)],
        );

        return 1 === (int) $count ? $key : null;
    }

    public function createCampaign(string $merchantId, string $name, int $cpc, int $publisher): string
    {
        CampaignRules::validateRates($cpc, $publisher);
        if (false === $this->db->fetchOne('SELECT id FROM merchants WHERE id = ?', [$merchantId])) {
            throw new \DomainException('Merchant not found.');
        }

        $id = self::id();
        $this->db->transactional(function (Connection $db) use ($id, $merchantId, $name, $cpc, $publisher): void {
            $db->insert('campaigns', [
                'id' => $id,
                'merchant_id' => $merchantId,
                'name' => $name,
                'currency' => 'EUR',
                'cpc_minor' => $cpc,
                'publisher_minor' => $publisher,
            ]);
            $store = new CampaignEventStore($db);
            $store->append($id, $store->load($id), 'CampaignCreated', [
                'merchantId' => $merchantId,
                'name' => $name,
                'currency' => 'EUR',
                'cpcMinor' => $cpc,
                'publisherMinor' => $publisher,
            ]);
        });

        return $id;
    }

    /** @return array<string, mixed>|null */
    public function campaign(string $merchantId, string $id): ?array
    {
        $row = $this->db->fetchAssociative('SELECT * FROM campaigns WHERE id = ? AND merchant_id = ?', [$id, $merchantId]);

        return false === $row ? null : $row;
    }

    /** @return list<array<string, mixed>> */
    public function campaigns(string $merchantId): array
    {
        return $this->db->fetchAllAssociative('SELECT * FROM campaigns WHERE merchant_id = ? ORDER BY name, id LIMIT 100', [$merchantId]);
    }

    public function deposit(string $merchantId, string $id, int $amount, string $key): void
    {
        if ($amount <= 0 || strlen($key) > 100 || '' === $key) {
            throw new \InvalidArgumentException('Positive deposit and idempotency key required.');
        }

        $this->db->transactional(function (Connection $db) use ($merchantId, $id, $amount, $key): void {
            $row = $db->fetchAssociative('SELECT status FROM campaigns WHERE id = ? AND merchant_id = ? FOR UPDATE', [$id, $merchantId]);
            if (false === $row) {
                throw new \DomainException('Campaign not found.');
            }

            $previous = $db->fetchOne('SELECT amount_minor FROM campaign_deposits WHERE campaign_id = ? AND idempotency_key = ?', [$id, $key]);
            if (false !== $previous) {
                if ((int) $previous !== $amount) {
                    throw new \LogicException('Idempotency key reused with different amount.');
                }

                return;
            }

            $store = new CampaignEventStore($db);
            $aggregate = $store->load($id);
            $aggregate->validateDeposit($amount);
            $db->insert('campaign_deposits', ['campaign_id' => $id, 'idempotency_key' => $key, 'amount_minor' => $amount]);
            $store->append($id, $aggregate, 'CampaignFunded', ['amountMinor' => $amount, 'idempotencyKey' => $key]);
        });
    }

    public function transition(string $merchantId, string $id, string $status): void
    {
        $this->db->transactional(function (Connection $db) use ($merchantId, $id, $status): void {
            $row = $db->fetchAssociative('SELECT * FROM campaigns WHERE id = ? AND merchant_id = ? FOR UPDATE', [$id, $merchantId]);
            if (false === $row) {
                throw new \DomainException('Campaign not found.');
            }

            $store = new CampaignEventStore($db);
            $aggregate = $store->load($id);
            $aggregate->validateTransition($status);
            $store->append($id, $aggregate, 'CampaignStatusChanged', ['status' => $status]);
        });
    }
}
