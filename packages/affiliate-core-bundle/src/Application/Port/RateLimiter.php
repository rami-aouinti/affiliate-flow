<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Port;

use AffiliateFlow\Core\Domain\Resilience\RateLimitDecision;
interface RateLimiter { public function consume(string $key,int $capacity,int $windowMs): RateLimitDecision; }
