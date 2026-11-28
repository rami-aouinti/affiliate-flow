<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Application\Tracking\DestinationPolicy;
use App\Application\Tracking\LinkSigner;
use PHPUnit\Framework\TestCase;

final class DestinationPolicyTest extends TestCase
{
    public function testDestinationPolicy(): void
    {
        self::assertSame('merchant.example', DestinationPolicy::host('https://merchant.example/phone'));
        self::assertNull(DestinationPolicy::host('http://merchant.example/phone'));
        self::assertNull(DestinationPolicy::host('https://merchant.example@evil.example/phone'));
        self::assertNull(DestinationPolicy::host('https://127.0.0.1/'));
        self::assertNull(DestinationPolicy::host('https://merchant.example:8080/'));
        self::assertNull(DestinationPolicy::host('https://merchant.example\\evil.example/'));
    }

    public function testSignature(): void
    {
        $signer = new LinkSigner(str_repeat('a', 32));
        $id = '3c05b852-1fc7-4874-8025-19bb7e9c0a2e';
        $token = $signer->sign($id);
        self::assertSame($id, $signer->verify($token));
        self::assertNull($signer->verify($token.'a'));
        self::assertNull((new LinkSigner(str_repeat('b', 32)))->verify($token));
    }
}
