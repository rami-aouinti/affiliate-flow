<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Domain\Resilience;

final readonly class ExponentialBackoff
{
    public function __construct(private int $initialMs=1000,private int $maxMs=300000)
    {
        if ($initialMs<1 || $maxMs<$initialMs) { throw new \InvalidArgumentException('Invalid retry bounds.'); }
    }

    public function delay(int $attempt,bool $jitter=false): int
    {
        if ($attempt<1) { throw new \InvalidArgumentException('Attempt must be positive.'); }
        $delay=(int)min($this->maxMs,$this->initialMs*2**min(30,$attempt-1));
        return $jitter?random_int((int)ceil($delay/2),$delay):$delay;
    }
}
