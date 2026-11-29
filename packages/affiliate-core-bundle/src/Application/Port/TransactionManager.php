<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Port;

interface TransactionManager { public function run(callable $work): mixed; }
