<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Messaging;

use AffiliateFlow\Core\Application\Port\Inbox;
use AffiliateFlow\Core\Application\Port\TransactionManager;
use AffiliateFlow\Core\Domain\Event\EventEnvelope;

final readonly class IdempotentConsumer
{
    public function __construct(private TransactionManager $transactions,private Inbox $inbox) {}
    public function consume(EventEnvelope $event,callable $project): bool
    {
        return $this->transactions->run(function() use ($event,$project): bool {
            if (!$this->inbox->claim($event->eventId)) { return false; }
            $project($event);
            return true;
        });
    }
}
