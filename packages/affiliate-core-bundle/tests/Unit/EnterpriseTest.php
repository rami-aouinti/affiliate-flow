<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
use AffiliateFlow\Core\Application\Port\BreakerStore;
use AffiliateFlow\Core\Application\Resilience\DistributedCircuitBreaker;
use AffiliateFlow\Core\Domain\Resilience\ExponentialBackoff;

final class EnterpriseTest extends TestCase
{
    public function testDeniedCircuitDoesNotInvokeOperation(): void
    {
        $store=$this->createMock(BreakerStore::class);
        $store->method('acquire')->willReturn(null);
        $store->expects(self::never())->method('complete');
        $this->expectException(RuntimeException::class);
        (new DistributedCircuitBreaker($store))->call('test',fn()=>self::fail('Operation must not execute'));
    }
    public function testSuccessReportsLease(): void
    {
        $store=$this->createMock(BreakerStore::class);
        $store->method('acquire')->willReturn('lease');
        $store->expects(self::once())->method('complete')->with('test','lease',true,3,30000);
        self::assertSame(42,(new DistributedCircuitBreaker($store))->call('test',fn()=>42));
    }
    public function testBackoffJitterBounded(): void
    {
        $value=(new ExponentialBackoff(100,300))->delay(20,true);
        self::assertGreaterThanOrEqual(150,$value);
        self::assertLessThanOrEqual(300,$value);
    }
}
