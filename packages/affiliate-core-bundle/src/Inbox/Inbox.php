<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Inbox;

use Doctrine\DBAL\Connection;
use AffiliateFlow\Core\Persistence\Transaction;
use AffiliateFlow\Core\Validation\Uuid;

final class Inbox implements \AffiliateFlow\Core\Application\Port\Inbox
{
    public function __construct(private readonly Connection $db) {}

    public function claim(string $eventId): bool
    {
        Transaction::requireActive($this->db);
        if (!Uuid::valid($eventId)) { throw new \InvalidArgumentException('Invalid event ID.'); }
        return $this->db->executeStatement('INSERT INTO core_inbox(event_id) VALUES (?) ON CONFLICT(event_id) DO NOTHING',[$eventId])===1;
    }
}
