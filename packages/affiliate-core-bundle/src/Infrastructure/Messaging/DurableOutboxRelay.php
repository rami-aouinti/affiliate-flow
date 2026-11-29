<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Messaging;

use AffiliateFlow\Core\Domain\Resilience\ExponentialBackoff;
use Doctrine\DBAL\Connection;

final readonly class DurableOutboxRelay
{
    public function __construct(private Connection $db,private ExponentialBackoff $backoff,private int $maxAttempts=10)
    {
        if ($maxAttempts<1||$maxAttempts>100) { throw new \InvalidArgumentException('Invalid attempt limit.'); }
    }
    public function run(callable $confirmedPublish,int $limit=100): array
    {
        if ($limit<1||$limit>1000) { throw new \InvalidArgumentException('Invalid batch size.'); }
        $result=['published'=>0,'retry'=>0,'dead'=>0];
        for ($i=0;$i<$limit;++$i) {
            $state=$this->db->transactional(function(Connection $db)use($confirmedPublish): string {
                $row=$db->fetchAssociative('SELECT event_id,event_type,payload,attempts FROM core_outbox WHERE published_at IS NULL AND dead_at IS NULL AND next_attempt_at<=now() ORDER BY next_attempt_at,created_at,event_id LIMIT 1 FOR UPDATE SKIP LOCKED');
                if ($row===false) { return 'empty'; }
                try { $confirmedPublish($row['event_id'],$row['event_type'],$row['payload']); }
                catch (\Exception) {
                    $attempt=(int)$row['attempts']+1;
                    if ($attempt >= $this->maxAttempts) {
                        $db->executeStatement('UPDATE core_outbox SET attempts=?,last_failed_at=now(),dead_at=now() WHERE event_id=?',[$attempt,$row['event_id']]);
                        return 'dead';
                    }
                    $db->executeStatement("UPDATE core_outbox SET attempts=?,last_failed_at=now(),next_attempt_at=now()+CAST(? AS bigint)*interval '1 millisecond' WHERE event_id=?",[$attempt,$this->backoff->delay($attempt,true),$row['event_id']]);
                    return 'retry';
                }
                $db->executeStatement('UPDATE core_outbox SET published_at=now() WHERE event_id=?',[$row['event_id']]);
                return 'published';
            });
            if ($state==='empty') { break; }
            ++$result[$state];
        }
        return $result;
    }
    public function requeue(string $id): bool
    {
        return $this->db->executeStatement('UPDATE core_outbox SET dead_at=NULL,attempts=0,next_attempt_at=now() WHERE event_id=? AND dead_at IS NOT NULL AND published_at IS NULL',[$id])===1;
    }
}
