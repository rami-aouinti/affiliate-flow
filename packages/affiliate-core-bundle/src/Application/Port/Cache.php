<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Port;

interface Cache { public function get(string $key): mixed; public function put(string $key,mixed $value,int $ttl): void; }
