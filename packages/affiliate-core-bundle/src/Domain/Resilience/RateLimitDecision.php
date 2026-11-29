<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Domain\Resilience;

final readonly class RateLimitDecision
{
    public function __construct(public bool $allowed,public int $remaining,public int $retryAfterMs) {}
}
