<?php

declare(strict_types=1);

namespace App\Application\Feed;

use AffiliateFlow\Core\Infrastructure\Storage\FeedObjectStorage;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class MerchantFeedJobs
{
    private const FIELDS = 'id,filename,format,status,size_bytes,row_count,accepted,rejected,created_at,finished_at';

    public function __construct(private readonly Connection $db, private readonly FeedObjectStorage $storage, private readonly string $enabled)
    {
    }

    /** @return array<string,mixed> */
    public function submit(string $merchant, string $id, string $filename, string $content): array
    {
        if ($this->enabled !== '1') {
            throw new ServiceUnavailableHttpException(60, 'Production feed intake paused.');
        }
        $format = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($format,['csv','json','xml'],true) || $filename==='' || mb_strlen($filename)>200
            || preg_match('~[\x00-\x1f\x7f/\\\\]~',$filename) || strlen($content)<1 || strlen($content)>1048576
            || !mb_check_encoding($content,'UTF-8') || str_contains($content,"\0")
            || ($format==='xml' && preg_match('/<!DOCTYPE/i',$content))) {
            throw new BadRequestHttpException('Invalid feed.');
        }

        return $this->db->transactional(function (Connection $db) use ($merchant,$id,$filename,$content,$format): array {
            $db->executeStatement('SELECT pg_advisory_xact_lock(hashtextextended(CAST(? AS text), 0))',[$merchant]);
            $hash = hash('sha256',$content);
            $existing = $db->fetchAssociative('SELECT id,merchant_id,filename,checksum,status FROM feed_jobs WHERE id=?',[$id]);
            if ($existing!==false) {
                if ($existing['merchant_id']!==$merchant || $existing['filename']!==$filename || !hash_equals((string)$existing['checksum'],$hash)) {
                    throw new ConflictHttpException('Idempotency conflict.');
                }
                return ['id'=>$id,'status'=>$existing['status']];
            }
            if ((int)$db->fetchOne("SELECT count(*) FROM feed_jobs WHERE merchant_id=? AND status='queued'",[$merchant])>=10) {
                throw new ServiceUnavailableHttpException(60,'Feed queue capacity reached.');
            }
            $key = 'production/'.$merchant.'/'.$id.'/'.$hash.'.'.$format;
            $this->storage->write($key,$content);
            $db->insert('feed_jobs',['id'=>$id,'merchant_id'=>$merchant,'filename'=>$filename,'format'=>$format,'object_key'=>$key,'checksum'=>$hash,'size_bytes'=>strlen($content)]);
            return ['id'=>$id,'status'=>'queued'];
        });
    }

    /** @return list<array<string,mixed>> */
    public function list(string $merchant): array
    {
        return $this->db->fetchAllAssociative("SELECT * FROM (SELECT ".self::FIELDS.",'native' AS origin FROM feed_jobs WHERE merchant_id=? UNION ALL SELECT id,filename,format,CASE WHEN status='completed' THEN 'imported' ELSE status END,NULL::integer,accepted+rejected,accepted,rejected,created_at,finished_at,'legacy' FROM legacy_feed_history WHERE merchant_id=? AND NOT EXISTS (SELECT 1 FROM feed_jobs n WHERE n.id=legacy_feed_history.id)) jobs ORDER BY created_at DESC,id LIMIT 100",[$merchant,$merchant]);
    }

    /** @return array<string,mixed> */
    public function detail(string $merchant,string $id): array
    {
        $row = $this->db->fetchAssociative('SELECT '.self::FIELDS.' FROM feed_jobs WHERE merchant_id=? AND id=?',[$merchant,$id]);
        if ($row===false) {
            $row=$this->db->fetchAssociative("SELECT id,filename,format,CASE WHEN status='completed' THEN 'imported' ELSE status END AS status,NULL::integer AS size_bytes,accepted+rejected AS row_count,accepted,rejected,created_at,finished_at,'legacy' AS origin FROM legacy_feed_history WHERE merchant_id=? AND id=?",[$merchant,$id]);
        }
        if ($row===false) {
            throw new NotFoundHttpException();
        }
        return $row;
    }
}
