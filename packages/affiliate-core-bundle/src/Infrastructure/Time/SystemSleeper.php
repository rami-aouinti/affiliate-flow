<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Time;

use AffiliateFlow\Core\Application\Port\Sleeper;
final class SystemSleeper implements Sleeper { public function sleep(int $milliseconds): void { if ($milliseconds<0) { throw new \InvalidArgumentException('Negative delay'); } usleep($milliseconds*1000); } }
