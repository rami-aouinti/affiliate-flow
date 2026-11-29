<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Fraud\FraudPolicy;
use App\Domain\Fraud\ShadowRiskModel;
use PHPUnit\Framework\TestCase;

final class ShadowRiskModelTest extends TestCase
{
    public function testShadowSignals(): void
    {
        $model = new ShadowRiskModel();
        self::assertSame(['score' => 0, 'rules' => []], $model->assess(0, 0, 0, 0));
        self::assertSame(['score' => 55, 'rules' => ['publisher_burst', 'link_concentration']], $model->assess(0, 0, 50, 2));
        self::assertSame(100, $model->assess(1, 10, 50, 2)['score']);
    }

    public function testConfigurableThreshold(): void
    {
        self::assertTrue((new FraudPolicy())->assess(1, 1, 1, 10, 60, 60, 80)['accepted']);
    }
}
