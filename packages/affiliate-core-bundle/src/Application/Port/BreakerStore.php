<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Port;

interface BreakerStore
{
    /** Returns an opaque probe lease or null when the circuit denies access. */
    public function acquire(string $key,int $cooldownMs): ?string;
    public function complete(string $key,string $lease,bool $success,int $threshold,int $cooldownMs): void;
}
