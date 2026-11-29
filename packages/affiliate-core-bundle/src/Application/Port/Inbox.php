<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Port;

interface Inbox { public function claim(string $eventId): bool; }
