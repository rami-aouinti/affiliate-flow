<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Port;

interface TokenVerifier { public function verify(string $token): ?array; }
