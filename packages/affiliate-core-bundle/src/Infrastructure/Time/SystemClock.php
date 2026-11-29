<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Time;

use AffiliateFlow\Core\Application\Port\Clock;
final class SystemClock implements Clock { public function now(): float { return microtime(true); } }
