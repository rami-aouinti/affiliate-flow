<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Resilience;

use AffiliateFlow\Core\Application\Port\BreakerStore;

final readonly class DistributedCircuitBreaker
{
    public function __construct(private BreakerStore $store,private int $threshold=3,private int $cooldownMs=30000)
    {
        if ($threshold<1||$cooldownMs<100||$cooldownMs>3600000) { throw new \InvalidArgumentException('Invalid breaker bounds.'); }
    }

    /** Redis unavailable => fail closed. Operation must respect a deadline shorter than the probe lease. */
    public function call(string $key,callable $operation): mixed
    {
        $lease=$this->store->acquire($key,$this->cooldownMs);
        if ($lease===null) { throw new \RuntimeException('Distributed circuit open.'); }
        try { $result=$operation(); }
        catch (\Throwable $error) {
            try { $this->store->complete($key,$lease,false,$this->threshold,$this->cooldownMs); } catch (\Throwable) {}
            throw $error;
        }
        $this->store->complete($key,$lease,true,$this->threshold,$this->cooldownMs);
        return $result;
    }
}
