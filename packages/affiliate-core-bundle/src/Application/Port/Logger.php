<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Port;

interface Logger { public function log(string $level,string $event,array $context=[]): void; }
