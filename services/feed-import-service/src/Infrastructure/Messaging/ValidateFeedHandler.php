<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use AffiliateFlow\Core\EventIdentifier;
use App\Application\Feed\FeedValidator;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

#[AsMessageHandler]
final class ValidateFeedHandler
{
    public function __construct(private readonly FeedValidator $validator)
    {
    }

    public function __invoke(ValidateFeed $message): void
    {
        if (!EventIdentifier::valid($message->jobId)) {
            throw new UnrecoverableMessageHandlingException('Invalid job ID.');
        }
        $this->validator->validate($message->jobId);
    }
}
