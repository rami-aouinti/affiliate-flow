<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Resilience;

use AffiliateFlow\Core\Application\Port\Clock;

final class CircuitBreaker
{
    private int $failures=0;
    private float $openUntil=0;
    private bool $probing=false;
    public function __construct(private readonly Clock $clock,private readonly int $threshold=3,private readonly float $cooldown=30.0)
    {
        if ($threshold<1||$cooldown<=0) { throw new \InvalidArgumentException('Invalid breaker bounds'); }
    }
    public function state(): string
    {
        if ($this->openUntil===0.0) { return 'closed'; }
        return $this->clock->now()<$this->openUntil?'open':'half-open';
    }
    public function call(callable $operation): mixed
    {
        $state=$this->state();
        if ($state==='open'||$this->probing) { throw new \RuntimeException('Circuit open.'); }
        $this->probing=$state==='half-open';
        try {
            $result=$operation();
            $this->failures=0; $this->openUntil=0.0;
            return $result;
        } catch (\Throwable $error) {
            if (++$this->failures >= $this->threshold || $this->probing) { $this->openUntil=$this->clock->now()+$this->cooldown; }
            throw $error;
        } finally { $this->probing=false; }
    }
}
