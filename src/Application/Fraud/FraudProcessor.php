<?php

declare(strict_types=1);

namespace App\Application\Fraud;

use App\Application\Revenue\SettlementService;
use App\Domain\Fraud\FraudPolicy;
use Doctrine\DBAL\Connection;

final class FraudProcessor
{
    public function __construct(
        private readonly Connection $db,
        private readonly FraudPolicy $policy,
        private readonly SettlementService $settlement,
    ) {
    }

    /** @return array{settled: int, rejected: int, unfunded: int} */
    public function process(int $limit, ?string $clickId = null): array
    {
        $counts = ['settled' => 0, 'rejected' => 0, 'unfunded' => 0];
        for ($i = 0; $i < $limit; ++$i) {
            $status = $this->db->transactional(function (Connection $db) use ($clickId): ?string {
                $click = null === $clickId
                    ? $db->fetchAssociative("SELECT id, tracking_link_id, recorded_at FROM clicks WHERE status = 'recorded' ORDER BY recorded_at, id LIMIT 1 FOR UPDATE SKIP LOCKED")
                    : $db->fetchAssociative("SELECT id, tracking_link_id, recorded_at FROM clicks WHERE status = 'recorded' AND id = ? FOR UPDATE", [$clickId]);
                if (false === $click) {
                    return null;
                }

                $prior = $db->fetchAssociative(
                    "SELECT count(*) FILTER (WHERE recorded_at >= CAST(? AS timestamptz) - interval '2 seconds') AS recent, count(*) AS minute
                    FROM clicks WHERE tracking_link_id = ? AND recorded_at >= CAST(? AS timestamptz) - interval '60 seconds'
                    AND (recorded_at, id) < (CAST(? AS timestamptz), CAST(? AS uuid))",
                    [$click['recorded_at'], $click['tracking_link_id'], $click['recorded_at'], $click['recorded_at'], $click['id']],
                );
                if (false === $prior) {
                    throw new \RuntimeException('Fraud history unavailable.');
                }

                $decision = $this->policy->assess((int) $prior['recent'], (int) $prior['minute']);
                $id = (string) $click['id'];
                $db->insert('fraud_assessments', [
                    'click_id' => $id,
                    'score' => $decision['score'],
                    'rules' => json_encode($decision['rules'], JSON_THROW_ON_ERROR),
                    'policy_version' => 1,
                ]);

                return $this->settlement->decide($id, $decision['accepted'], $decision['accepted'] ? 'auto:v1:accepted' : 'auto:v1:'.implode(',', $decision['rules']));
            });
            if (null === $status) {
                break;
            }

            if (isset($counts[$status])) {
                ++$counts[$status];
            }
        }

        return $counts;
    }
}
