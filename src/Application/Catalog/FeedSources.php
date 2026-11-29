<?php

declare(strict_types=1);

namespace App\Application\Catalog;

use App\Application\Partners\PartnerService;
use App\Infrastructure\Import\RemoteFeedFetcher;
use Doctrine\DBAL\Connection;

final class FeedSources
{
    public function __construct(
        private readonly Connection $db,
        private readonly RemoteFeedFetcher $fetcher,
        private readonly FeedJobs $jobs,
    ) {
    }

    public function create(string $merchant, string $name, string $url, string $format, int $interval): string
    {
        $this->fetcher->validate($url);
        $name = trim($name);
        if ('' === $name || mb_strlen($name) > 120 || !in_array($format, ['csv', 'xml', 'json'], true)
            || !in_array($interval, [15, 60, 360, 1440], true)
        ) {
            throw new \InvalidArgumentException('Invalid source configuration.');
        }

        return $this->db->transactional(function (Connection $db) use ($merchant, $name, $url, $format, $interval): string {
            $db->fetchOne('SELECT id FROM merchants WHERE id = ? FOR UPDATE', [$merchant]);
            if ((int) $db->fetchOne('SELECT count(*) FROM feed_sources WHERE merchant_id = ?', [$merchant]) >= 20) {
                throw new \InvalidArgumentException('Source limit reached.');
            }

            $id = PartnerService::id();
            $db->insert('feed_sources', ['id' => $id, 'merchant_id' => $merchant, 'name' => $name, 'url' => $url, 'format' => $format, 'interval_minutes' => $interval]);

            return $id;
        });
    }

    /** @return list<array<string, mixed>> */
    public function list(string $merchant): array
    {
        return $this->db->fetchAllAssociative('SELECT id, name, url, format, interval_minutes, enabled, next_run_at, last_run_at, last_job_id, last_error FROM feed_sources WHERE merchant_id = ? ORDER BY name, id', [$merchant]);
    }

    public function change(string $merchant, string $id, string $action): bool
    {
        $sql = match ($action) {
            'pause' => 'UPDATE feed_sources SET enabled = false WHERE merchant_id = ? AND id = ?',
            'resume' => 'UPDATE feed_sources SET enabled = true, next_run_at = now() WHERE merchant_id = ? AND id = ?',
            'run' => 'UPDATE feed_sources SET next_run_at = now() WHERE merchant_id = ? AND id = ? AND enabled',
            default => throw new \InvalidArgumentException('Unknown source action.'),
        };

        return 1 === (int) $this->db->executeStatement($sql, [$merchant, $id]);
    }

    public function runOne(): bool
    {
        return $this->db->transactional(function (Connection $db): bool {
            CatalogWriteFence::assertWritable($db);
            $source = $db->fetchAssociative('SELECT * FROM feed_sources WHERE enabled AND next_run_at <= now() ORDER BY next_run_at, id LIMIT 1 FOR UPDATE SKIP LOCKED');
            if (false === $source) {
                return false;
            }

            $job = null;
            $error = null;
            try {
                $content = $this->fetcher->fetch((string) $source['url']);
                $job = $this->jobs->enqueue((string) $source['merchant_id'], 'scheduled-'.(string) $source['id'].'.'.(string) $source['format'], $content);
            } catch (\InvalidArgumentException | \RuntimeException | \Symfony\Contracts\HttpClient\Exception\ExceptionInterface) {
                $error = 'Remote fetch or enqueue failed. Verify the approved host, file and queue capacity.';
            }

            $db->executeStatement("UPDATE feed_sources SET last_run_at = now(), next_run_at = now() + interval '1 minute' * interval_minutes, last_job_id = ?, last_error = ? WHERE id = ?", [$job, $error, $source['id']]);

            return true;
        });
    }
}
