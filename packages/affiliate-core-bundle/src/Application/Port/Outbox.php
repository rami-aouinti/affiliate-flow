<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Port;

use AffiliateFlow\Core\Domain\Event\EventEnvelope;
interface Outbox { public function append(EventEnvelope $event): void; }
