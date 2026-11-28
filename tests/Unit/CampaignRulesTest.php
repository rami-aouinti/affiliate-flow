<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Campaign\CampaignRules;
use PHPUnit\Framework\TestCase;

final class CampaignRulesTest extends TestCase
{
    public function testInvalidShare(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        CampaignRules::validateRates(30, 31);
    }

    public function testActivationRequiresBudget(): void
    {
        self::assertFalse(CampaignRules::canTransition('draft', 'active', 29, 30));
        self::assertTrue(CampaignRules::canTransition('draft', 'active', 30, 30));
        self::assertFalse(CampaignRules::canTransition('closed', 'active', 100, 30));
        self::assertTrue(CampaignRules::canTransition('active', 'paused', 100, 30));
    }
}
