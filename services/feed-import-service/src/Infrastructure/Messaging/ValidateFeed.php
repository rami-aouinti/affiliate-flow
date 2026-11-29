<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

final readonly class ValidateFeed
{
    public function __construct(public string $jobId)
    {
    }
}
