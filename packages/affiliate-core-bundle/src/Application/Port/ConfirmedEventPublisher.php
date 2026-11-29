<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Port;

interface ConfirmedEventPublisher { public function publish(string $exchangeName,string $id,string $type,string $payload,array $bindings): void; }
