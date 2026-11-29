<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Port;

interface Sleeper { public function sleep(int $milliseconds): void; }
