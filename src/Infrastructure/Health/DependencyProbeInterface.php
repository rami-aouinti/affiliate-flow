<?php

declare(strict_types=1);

namespace App\Infrastructure\Health;

interface DependencyProbeInterface
{
    /** @return array{postgres: bool, rabbitmq: bool} */
    public function check(): array;
}
