<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Infrastructure\Messaging\FailureRouter;
use PHPUnit\Framework\TestCase;

final class FailureRouterTest extends TestCase
{
    public function testRetryAndDeadLetterRouting(): void
    {
        self::assertSame('catalog.search.retry', FailureRouter::destination('catalog.search', 0, false));
        self::assertSame('catalog.search.retry', FailureRouter::destination('catalog.search', 2, false));
        self::assertSame('catalog.search.dead', FailureRouter::destination('catalog.search', 3, false));
        self::assertSame('reporting.events.dead', FailureRouter::destination('reporting.events', 0, true));
    }
}
