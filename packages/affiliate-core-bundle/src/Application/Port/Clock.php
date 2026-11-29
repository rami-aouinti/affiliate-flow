<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Port;

interface Clock { public function now(): float; }
