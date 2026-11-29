<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Fraud\FraudPolicy;
use PHPUnit\Framework\TestCase;

final class FraudPolicyTest extends TestCase
{
    public function testPolicy(): void
    {
        $policy = new FraudPolicy();
        self::assertSame(['score' => 0, 'accepted' => true, 'rules' => []], $policy->assess(0, 0));
        self::assertSame(['score' => 60, 'accepted' => false, 'rules' => ['rapid_repeat']], $policy->assess(1, 1));
        self::assertSame(['score' => 60, 'accepted' => false, 'rules' => ['link_velocity']], $policy->assess(0, 10));
        self::assertSame(['score' => 100, 'accepted' => false, 'rules' => ['rapid_repeat', 'link_velocity']], $policy->assess(1, 10));
    }
}
