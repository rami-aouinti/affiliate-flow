<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Port;

interface TokenProvider { public function token(): string; public function invalidate(): void; }
