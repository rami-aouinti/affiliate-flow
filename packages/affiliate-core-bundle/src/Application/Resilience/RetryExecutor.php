<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Resilience;

use AffiliateFlow\Core\Application\Port\Sleeper;
use AffiliateFlow\Core\Domain\Resilience\ExponentialBackoff;

final readonly class RetryExecutor
{
    public function __construct(private Sleeper $sleeper,private ExponentialBackoff $backoff) {}
    /** Caller must ensure operation is idempotent and classify transient errors explicitly. */
    public function execute(callable $operation,callable $retryable,int $maxAttempts=3): mixed
    {
        if ($maxAttempts<1||$maxAttempts>10) { throw new \InvalidArgumentException('Invalid retry attempts'); }
        for ($attempt=1;;++$attempt) {
            try { return $operation(); }
            catch (\Exception $error) {
                if ($attempt >= $maxAttempts || !$retryable($error)) { throw $error; }
                $this->sleeper->sleep($this->backoff->delay($attempt));
            }
        }
    }
}
