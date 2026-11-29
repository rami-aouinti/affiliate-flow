<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Infrastructure\Messaging\WebhookTransport;
use PHPUnit\Framework\TestCase;

final class WebhookTransportTest extends TestCase
{
    public function testSignature(): void
    {
        self::assertSame(hash_hmac('sha256', '123.delivery.{}', 'secret'), WebhookTransport::signature('secret', '123', 'delivery', '{}'));
    }

    public function testUnapprovedHost(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new WebhookTransport('hooks.example.com'))->validate('https://other.example.com/event');
    }

    public function testApprovedHost(): void
    {
        (new WebhookTransport('hooks.example.com'))->validate('https://hooks.example.com/event');
        $this->addToAssertionCount(1);
    }
}
