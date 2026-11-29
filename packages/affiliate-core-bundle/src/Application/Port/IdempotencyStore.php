<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Port;

interface IdempotencyStore
{
    /** Execute and persist a JSON result atomically with local database work. */
    public function execute(string $tenant,string $operation,string $key,string $hash,callable $work): array;
}
