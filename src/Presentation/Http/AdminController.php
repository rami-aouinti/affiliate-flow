<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Infrastructure\Security\JwtVerifier;
use App\Infrastructure\Analytics\ClickHouse;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class AdminController
{
    public function __construct(private readonly JwtVerifier $jwt, private readonly Connection $db, private readonly ClickHouse $warehouse)
    {
    }

    #[Route('/api/v1/admin/{section}', requirements: ['section' => 'overview|merchants|publishers|campaigns|fraud|finance|catalog|audit|analytics|warehouse|risk'], methods: ['GET'])]
    public function read(Request $request, string $section): JsonResponse
    {
        $header = $request->headers->get('Authorization', '');
        $identity = preg_match('/^Bearer ([^\s]+)$/iD', $header, $matches) ? $this->jwt->verify($matches[1]) : null;
        if (null === $identity) {
            return new JsonResponse(['detail' => 'Administrator bearer token required.'], 401);
        }

        if (!in_array('platform-admin', $identity['roles'], true) || !in_array('admin:read', $identity['scopes'], true)) {
            return new JsonResponse(['detail' => 'Administrator role and scope required.'], 403);
        }

        $this->db->insert('admin_audit', ['subject' => $identity['subject'], 'operation' => 'read:'.$section]);
        if ('risk' === $section) {
            $distribution = $this->db->fetchAllAssociative("SELECT (score / 10) * 10 AS bucket,count(*) AS total,count(*) FILTER (WHERE c.status = 'rejected') AS rejected FROM fraud_assessments f JOIN clicks c ON c.id = f.click_id WHERE f.assessed_at >= now() - interval '30 days' GROUP BY 1 ORDER BY 1");
            $daily = $this->db->fetchAllAssociative("SELECT (f.assessed_at AT TIME ZONE 'UTC')::date AS day,count(*) AS assessed,count(*) FILTER (WHERE c.status = 'rejected') AS rejected,count(*) FILTER (WHERE f.shadow_score >= 60) AS shadow_flagged,count(f.shadow_score) AS shadow_assessed FROM fraud_assessments f JOIN clicks c ON c.id = f.click_id WHERE f.assessed_at >= now() - interval '30 days' GROUP BY 1 ORDER BY 1");
            $rules = $this->db->fetchAllAssociative("SELECT rule,count(*) AS total FROM fraud_assessments f CROSS JOIN LATERAL jsonb_array_elements_text(f.shadow_rules) AS r(rule) WHERE f.assessed_at >= now() - interval '30 days' GROUP BY rule ORDER BY total DESC");
            $recent = $this->db->fetchAllAssociative('SELECT f.click_id,f.score,f.shadow_score,f.features,f.rules,f.shadow_rules,f.policy_version,c.status,f.assessed_at FROM fraud_assessments f JOIN clicks c ON c.id = f.click_id ORDER BY f.assessed_at DESC,f.click_id LIMIT 100');

            return new JsonResponse(['policy' => $this->db->fetchAssociative('SELECT * FROM fraud_policy_config WHERE id = 1'), 'distribution' => $distribution, 'daily' => $daily, 'rules' => $rules, 'recent' => $recent], 200, ['Cache-Control' => 'no-store']);
        }

        if ('warehouse' === $section) {
            if (!$this->warehouse->enabled()) {
                return new JsonResponse(['enabled' => false, 'items' => [], 'daily' => []]);
            }

            try {
                $items = json_decode($this->warehouse->query('SELECT event_type, count() AS total FROM affiliate_events FINAL GROUP BY event_type ORDER BY event_type FORMAT JSON'), true, 512, JSON_THROW_ON_ERROR);
                $daily = json_decode($this->warehouse->query("SELECT toDate(occurred_at) AS day, count() AS events, countIf(event_type = 'ClickSettled') AS settled, sumIf(JSONExtractUInt(payload, 'chargeMinor'), event_type = 'ClickSettled') AS charge_minor, sumIf(JSONExtractUInt(payload, 'publisherMinor'), event_type = 'ClickSettled') AS publisher_minor, sumIf(JSONExtractUInt(payload, 'platformMinor'), event_type = 'ClickSettled') AS platform_minor FROM affiliate_events FINAL WHERE occurred_at >= today() - 89 GROUP BY day ORDER BY day FORMAT JSON"), true, 512, JSON_THROW_ON_ERROR);

                return new JsonResponse(['enabled' => true, 'items' => $items['data'] ?? [], 'daily' => $daily['data'] ?? []], 200, ['Cache-Control' => 'no-store']);
            } catch (\Exception) {
                return new JsonResponse(['detail' => 'Warehouse unavailable.'], 503);
            }
        }

        if ('analytics' === $section) {
            $daily = $this->db->fetchAllAssociative("SELECT day, sum(recorded) AS recorded, sum(validated) AS validated, sum(rejected) AS rejected, sum(settled) AS settled, sum(unfunded) AS unfunded, sum(charge_minor) AS charge_minor, sum(publisher_minor) AS publisher_minor, sum(platform_minor) AS platform_minor FROM reporting_daily WHERE day >= (now() AT TIME ZONE 'UTC')::date - 89 GROUP BY day ORDER BY day");
            $fraud = $this->db->fetchAllAssociative("SELECT extract(isodow FROM assessed_at AT TIME ZONE 'UTC')::int AS weekday, extract(hour FROM assessed_at AT TIME ZONE 'UTC')::int AS hour, count(*) AS assessed, count(*) FILTER (WHERE EXISTS (SELECT 1 FROM clicks c WHERE c.id = fraud_assessments.click_id AND c.status = 'rejected')) AS flagged FROM fraud_assessments WHERE assessed_at >= now() - interval '30 days' GROUP BY 1, 2 ORDER BY 1, 2");
            $campaigns = $this->db->fetchAllAssociative('SELECT status, count(*) AS count, sum(balance_minor) AS balance_minor FROM campaigns GROUP BY status ORDER BY status');
            $feeds = $this->db->fetchAllAssociative("SELECT status, count(*) AS count FROM feed_jobs WHERE created_at >= now() - interval '30 days' GROUP BY status ORDER BY status");

            return new JsonResponse(['daily' => $daily, 'fraud' => $fraud, 'campaigns' => $campaigns, 'feeds' => $feeds], 200, ['Cache-Control' => 'no-store']);
        }

        if ('overview' === $section) {
            $data = $this->db->fetchAssociative(
                "SELECT (SELECT count(*) FROM merchants) AS merchants,
                 (SELECT count(*) FROM publishers) AS publishers,
                 (SELECT count(*) FROM offers) AS offers,
                 (SELECT count(*) FROM campaigns WHERE status = 'active') AS active_campaigns,
                 (SELECT count(*) FROM clicks) AS clicks,
                 (SELECT count(*) FROM clicks WHERE status = 'rejected') AS rejected,
                 (SELECT count(*) FROM clicks WHERE status = 'settled') AS settled,
                 (SELECT coalesce(sum(charge_minor), 0) FROM settlements) AS charge_minor,
                 (SELECT coalesce(sum(publisher_minor), 0) FROM settlements) AS publisher_minor,
                 (SELECT coalesce(sum(platform_minor), 0) FROM settlements) AS platform_minor,
                 (SELECT count(*) FROM catalog_outbox WHERE published_at IS NULL) AS catalog_pending,
                 (SELECT count(*) FROM tracking_outbox WHERE published_at IS NULL) AS tracking_pending,
                 (SELECT count(*) FROM revenue_outbox WHERE published_at IS NULL) AS revenue_pending,
                 (SELECT count(*) FROM search_index_pending) AS index_pending",
            ) ?: [];

            return new JsonResponse($data, 200, ['Cache-Control' => 'no-store']);
        }

        $sql = match ($section) {
            'merchants' => 'SELECT id, name FROM merchants ORDER BY name, id LIMIT 100',
            'publishers' => 'SELECT id, name, key_version FROM publishers ORDER BY name, id LIMIT 100',
            'campaigns' => 'SELECT id, name, merchant_id, status, balance_minor, cpc_minor, publisher_minor FROM campaigns ORDER BY id LIMIT 100',
            'fraud' => 'SELECT f.click_id, f.score, f.rules, f.policy_version, f.assessed_at, c.status FROM fraud_assessments f JOIN clicks c ON c.id = f.click_id ORDER BY f.assessed_at DESC, f.click_id LIMIT 100',
            'finance' => 'SELECT click_id, charge_minor, publisher_minor, platform_minor, currency, settled_at FROM settlements ORDER BY settled_at DESC, click_id LIMIT 100',
            'catalog' => 'SELECT id, merchant_id, title, ean, price_minor, version FROM offers ORDER BY id LIMIT 100',
            'audit' => 'SELECT id, subject, operation, occurred_at FROM admin_audit ORDER BY id DESC LIMIT 100',
            default => throw new \InvalidArgumentException('Unknown section.'),
        };

        return new JsonResponse(['items' => $this->db->fetchAllAssociative($sql)], 200, ['Cache-Control' => 'no-store']);
    }
}
