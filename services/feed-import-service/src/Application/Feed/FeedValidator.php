<?php

declare(strict_types=1);

namespace App\Application\Feed;

use AffiliateFlow\Core\Infrastructure\Storage\FeedObjectStorage;
use App\Infrastructure\Import\CatalogClient;
use App\Infrastructure\Import\FeedReader;
use Doctrine\DBAL\Connection;

final class FeedValidator
{
    public function __construct(private readonly Connection $db, private readonly FeedObjectStorage $storage, private readonly FeedReader $reader, private readonly CatalogClient $catalog, private readonly string $productionEnabled = '0')
    {
    }

    /** @return array<string,mixed> */
    public function validate(?string $id = null): array
    {
        $result = $this->db->transactional(function (Connection $db) use ($id): array {
            $job = $id === null
                ? $db->fetchAssociative("SELECT * FROM feed_jobs WHERE status='queued' ORDER BY created_at,id LIMIT 1 FOR UPDATE SKIP LOCKED")
                : $db->fetchAssociative("SELECT * FROM feed_jobs WHERE id=? AND status='queued' FOR UPDATE", [$id]);
            if ($job === false) {
                return ['processed'=>0];
            }
            if ($job['merchant_id'] !== '00000000-0000-4000-8000-000000000101' && $this->productionEnabled !== '1') {
                throw new \RuntimeException('Production feed processing paused.');
            }
            // Storage failures roll back, allowing the job to be retried.
            $data = $this->storage->read((string) $job['object_key']);
            $dir = sys_get_temp_dir().'/affiliate-feed-'.bin2hex(random_bytes(16));
            if (!mkdir($dir, 0700)) {
                throw new \RuntimeException('Cannot create temporary directory.');
            }
            $file = $dir.'/feed.'.$job['format'];
            $rows = 0;
            $batch = [];
            $accepted = $rejected = 0;
            $status = 'validated';
            try {
                if (strlen($data)!==(int)$job['size_bytes'] || !hash_equals((string)$job['checksum'], hash('sha256',$data)) || !mb_check_encoding($data,'UTF-8')) {
                    throw new \InvalidArgumentException('Invalid feed integrity or encoding.');
                }
                if (file_put_contents($file,$data) !== strlen($data)) {
                    throw new \RuntimeException('Cannot write temporary feed.');
                }
                foreach ($this->reader->read($file) as $row) {
                    if ($row === [] || ++$rows > 1000) {
                        throw new \InvalidArgumentException('Invalid row or too many rows.');
                    }
                    $batch[] = $row;
                }
                if ($rows === 0) {
                    throw new \InvalidArgumentException('Empty feed.');
                }
            } catch (\InvalidArgumentException|\JsonException) {
                $status = 'failed';
            } finally {
                if (is_file($file)) {
                    unlink($file);
                }
                rmdir($dir);
            }
            if ($status === 'validated') {
                $receipt = $this->catalog->import((string)$job['id'], (string)$job['merchant_id'], $batch);
                $accepted = $receipt['accepted'];
                $rejected = $receipt['rejected'];
                $status = $rejected === 0 ? 'imported' : ($accepted === 0 ? 'failed' : 'partial');
            }
            $db->executeStatement('UPDATE feed_jobs SET status=?,row_count=?,accepted=?,rejected=?,finished_at=now() WHERE id=?',[$status,$rows,$accepted,$rejected,$job['id']]);
            return ['processed'=>1,'id'=>$job['id'],'status'=>$status,'rows'=>$rows,'accepted'=>$accepted,'rejected'=>$rejected];
        });
        return $result;
    }
}
