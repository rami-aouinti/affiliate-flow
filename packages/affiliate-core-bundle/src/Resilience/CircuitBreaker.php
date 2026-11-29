<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Resilience;

final class CircuitBreaker
{
    private int $failures=0;
    private float $openUntil=0;
    public function __construct(private readonly int $threshold=3,private readonly float $cooldown=30.0)
    {
        if ($threshold<1 || $cooldown<=0) { throw new \InvalidArgumentException('Invalid breaker configuration.'); }
    }

    public function call(callable $operation): mixed
    {
        if (microtime(true)<$this->openUntil) { throw new \RuntimeException('Circuit open.'); }
        try {
            $result=$operation();
            $this->failures=0;
            $this->openUntil=0;
            return $result;
        } catch (\Throwable $e) {
            if (++$this->failures >= $this->threshold) { $this->openUntil=microtime(true)+$this->cooldown; }
            throw $e;
        }
    }
}
