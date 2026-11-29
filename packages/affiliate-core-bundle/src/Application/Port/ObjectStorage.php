<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Port;

interface ObjectStorage { public function write(string $key,string $content): void; public function read(string $key): string; }
