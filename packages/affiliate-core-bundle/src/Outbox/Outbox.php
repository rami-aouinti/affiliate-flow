<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Outbox;

use Doctrine\DBAL\Connection;
use AffiliateFlow\Core\Domain\Event\EventEnvelope;
use AffiliateFlow\Core\Persistence\Transaction;

final class Outbox implements \AffiliateFlow\Core\Application\Port\Outbox
{
    public function __construct(private readonly Connection $db) {}

    public function append(EventEnvelope $event): void
    {
        Transaction::requireActive($this->db);
        $this->db->insert('core_outbox',['event_id'=>$event->eventId,'event_type'=>$event->type,'payload'=>json_encode($event,JSON_THROW_ON_ERROR)]);
    }

    public function relayOne(callable $publish): bool
    {
        return $this->db->transactional(function(Connection $db) use ($publish): bool {
            $row=$db->fetchAssociative('SELECT event_id,event_type,payload FROM core_outbox WHERE published_at IS NULL ORDER BY created_at,event_id LIMIT 1 FOR UPDATE SKIP LOCKED');
            if ($row===false) { return false; }
            $publish($row['event_id'],$row['event_type'],$row['payload']);
            $db->executeStatement('UPDATE core_outbox SET published_at=now() WHERE event_id=?',[$row['event_id']]);
            return true;
        });
    }
}
