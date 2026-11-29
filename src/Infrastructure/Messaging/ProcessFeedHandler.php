<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use App\Application\Catalog\FeedJobs;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class ProcessFeedHandler
{
    public function __construct(private readonly FeedJobs $jobs)
    {
    }

    public function __invoke(ProcessFeed $message): void
    {
        $this->jobs->processOne($message->jobId);
    }
}
