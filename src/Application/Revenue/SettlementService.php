<?php

declare(strict_types=1);

namespace App\Application\Revenue;

use App\Application\Partners\PartnerService;
use App\Application\Webhook\Webhooks;
use App\Infrastructure\Persistence\CampaignEventStore;
use Doctrine\DBAL\Connection;

final class SettlementService
{
    public function __construct(
        private readonly Connection $db,
        private readonly CampaignEventStore $store,
        private readonly Webhooks $webhooks,
    ) {
    }

    public function decide(string $clickId, bool $accepted, string $reason): string
    {
        if ('' === trim($reason) || mb_strlen($reason) > 200) {
            throw new \InvalidArgumentException('A decision reason is required.');
        }

        return $this->db->transactional(function (Connection $db) use ($clickId, $accepted, $reason): string {
            $click = $db->fetchAssociative('SELECT * FROM clicks WHERE id = ? FOR UPDATE', [$clickId]);
            if (false === $click) {
                throw new \DomainException('Click not found.');
            }

            $previous = $db->fetchAssociative('SELECT accepted, reason FROM click_validations WHERE click_id = ?', [$clickId]);
            if (false !== $previous) {
                $wasAccepted = in_array($previous['accepted'], [true, 1, '1', 't', 'true'], true);
                if ($wasAccepted !== $accepted || $previous['reason'] !== $reason) {
                    throw new \LogicException('Conflicting validation decision.');
                }

                return (string) $click['status'];
            }

            $db->insert('click_validations', [
                'click_id' => $clickId,
                'accepted' => $accepted ? 'true' : 'false',
                'reason' => $reason,
            ]);

            $data = [
                'clickId' => $clickId,
                'campaignId' => (string) $click['campaign_id'],
                'publisherId' => (string) $click['publisher_id'],
                'merchantId' => (string) $click['merchant_id'],
                'offerId' => (string) $click['offer_id'],
            ];
            $this->emit($clickId, $accepted ? 'ClickValidated' : 'ClickRejected', $data + ['reason' => $reason]);
            if (!$accepted) {
                $db->update('clicks', ['status' => 'rejected'], ['id' => $clickId]);

                return 'rejected';
            }

            $campaignId = (string) $click['campaign_id'];
            $db->fetchOne('SELECT id FROM campaigns WHERE id = ? FOR UPDATE', [$campaignId]);
            $state = $this->store->load($campaignId);
            $charge = (int) $click['cpc_minor'];
            $publisher = (int) $click['publisher_minor'];
            try {
                $state->validateCharge($charge);
            } catch (\LogicException) {
                $db->update('clicks', ['status' => 'unfunded'], ['id' => $clickId]);
                $this->emit($clickId, 'SettlementRejected', $data + ['reason' => 'campaign_ineligible']);

                return 'unfunded';
            }

            $amounts = ['chargeMinor' => $charge, 'publisherMinor' => $publisher, 'platformMinor' => $charge - $publisher, 'currency' => (string) $click['currency']];
            $this->store->append($campaignId, $state, 'CampaignCharged', ['clickId' => $clickId, 'amountMinor' => $charge] + $amounts);
            $db->insert('settlements', [
                'click_id' => $clickId,
                'campaign_id' => $campaignId,
                'publisher_id' => $click['publisher_id'],
                'charge_minor' => $charge,
                'publisher_minor' => $publisher,
                'platform_minor' => $charge - $publisher,
                'currency' => $click['currency'],
            ]);
            $db->update('clicks', ['status' => 'settled'], ['id' => $clickId]);
            $this->emit($clickId, 'ClickSettled', $data + $amounts);

            return 'settled';
        });
    }

    /** @param array<string, mixed> $payload */
    private function emit(string $clickId, string $type, array $payload): void
    {
        $id = PartnerService::id();
        $this->db->insert('revenue_outbox', [
            'id' => $id,
            'click_id' => $clickId,
            'event_type' => $type,
            'payload' => json_encode([
                'eventId' => $id,
                'type' => $type,
                'schemaVersion' => 1,
                'occurredAt' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(DATE_ATOM),
            ] + $payload, JSON_THROW_ON_ERROR),
        ]);
        if ('ClickSettled' === $type) {
            $this->webhooks->enqueue((string) $payload['merchantId'], $id, [
                'eventId' => $id,
                'type' => $type,
                'schemaVersion' => 1,
                'clickId' => $payload['clickId'],
                'campaignId' => $payload['campaignId'],
                'chargeMinor' => $payload['chargeMinor'],
                'currency' => $payload['currency'],
            ]);
        }
    }
}
