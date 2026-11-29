<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Port;

interface Lock { public function acquire(string $key,int $ttl=10): ?string; public function release(string $key,string $owner): bool; }
