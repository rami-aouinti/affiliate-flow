<?php

declare(strict_types=1);

namespace App\Application\Catalog;

use App\Application\Partners\PartnerService;
use App\Infrastructure\Import\FeedReader;
use Doctrine\DBAL\Connection;

final class FeedJobs
{
    public function __construct(
        private readonly Connection $db,
        private readonly CatalogService $catalog,
        private readonly FeedReader $reader,
    ) {
    }

    public function enqueue(string $merchant, string $filename, string $content): string
    {
        $format = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($format, ['csv', 'xml', 'json'], true) || '' === $content || strlen($content) > 1048576
            || mb_strlen($filename) > 200 || preg_match('/[\x00-\x1f\x7f\/\\\\]/', $filename)
            || !mb_check_encoding($content, 'UTF-8') || str_contains($content, "\0")
            || ('xml' === $format && preg_match('/<!DOCTYPE/i', $content))
        ) {
            throw new \InvalidArgumentException('Use a UTF-8 CSV, XML or JSON file up to 1 MiB, without XML DTD.');
        }

        return $this->db->transactional(function (Connection $db) use ($merchant, $filename, $format, $content): string {
            $db->fetchOne('SELECT id FROM merchants WHERE id = ? FOR UPDATE', [$merchant]);
            if ((int) $db->fetchOne("SELECT count(*) FROM feed_jobs WHERE merchant_id = ? AND status = 'queued'", [$merchant]) >= 10) {
                throw new \InvalidArgumentException('At most ten queued imports per merchant.');
            }

            $id = PartnerService::id();
            $db->insert('feed_jobs', ['id' => $id, 'merchant_id' => $merchant, 'filename' => $filename, 'format' => $format, 'payload' => $content]);

            return $id;
        });
    }

    /** @return list<array<string, mixed>> */
    public function history(string $merchant): array
    {
        return $this->db->fetchAllAssociative('SELECT id, filename, format, status, accepted, rejected, errors, created_at, finished_at FROM feed_jobs WHERE merchant_id = ? ORDER BY created_at DESC, id LIMIT 100', [$merchant]);
    }

    public function processOne(): bool
    {
        return $this->db->transactional(function (Connection $db): bool {
            $job = $db->fetchAssociative("SELECT * FROM feed_jobs WHERE status = 'queued' ORDER BY created_at, id LIMIT 1 FOR UPDATE SKIP LOCKED");
            if (false === $job) {
                return false;
            }

            $base = tempnam(sys_get_temp_dir(), 'affiliate-feed-');
            if (false === $base) {
                throw new \RuntimeException('Temporary storage unavailable.');
            }

            $path = $base.'.'.(string) $job['format'];
            $accepted = 0;
            $rejected = 0;
            $errors = [];
            $status = 'completed';
            try {
                if (!rename($base, $path) || false === file_put_contents($path, (string) $job['payload'])) {
                    throw new \RuntimeException('Temporary storage unavailable.');
                }

                // Validate and bound the whole document before making catalog changes.
                try {
                    $rows = [];
                    foreach ($this->reader->read($path) as $row) {
                        $rows[] = $row;
                        if (count($rows) > 1000) {
                            throw new \InvalidArgumentException('Feed exceeds 1000 records.');
                        }
                    }

                    if ([] === $rows) {
                        throw new \InvalidArgumentException('Feed has no records.');
                    }
                } catch (\InvalidArgumentException | \JsonException) {
                    $rows = [];
                    $status = 'failed';
                    $errors[] = ['row' => 0, 'reason' => 'Invalid, empty or oversized feed document.'];
                }

                foreach ($rows as $i => $row) {
                    try {
                        $this->catalog->upsert((string) $job['merchant_id'], $row);
                        ++$accepted;
                    } catch (\InvalidArgumentException) {
                        ++$rejected;
                        if (count($errors) < 100) {
                            $errors[] = ['row' => $i + 1, 'reason' => 'Invalid offer fields.'];
                        }
                    }
                }

                if ($rejected > 0) {
                    $status = $accepted > 0 ? 'partial' : 'failed';
                }

                $db->executeStatement('UPDATE feed_jobs SET status = ?, accepted = ?, rejected = ?, errors = ?, payload = ?, finished_at = now() WHERE id = ?', [$status, $accepted, $rejected, json_encode($errors, JSON_THROW_ON_ERROR), '', $job['id']]);

                return true;
            } finally {
                if (is_file($path)) {
                    unlink($path);
                }

                if (is_file($base)) {
                    unlink($base);
                }
            }
        });
    }
}
