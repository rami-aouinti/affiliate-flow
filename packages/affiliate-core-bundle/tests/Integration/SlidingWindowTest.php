<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
use Predis\Client;
use AffiliateFlow\Core\Infrastructure\Cache\RedisSlidingWindow;
final class SlidingWindowTest extends TestCase
{
    public function testWindowDeniesThirdRequest(): void
    {
        $url=getenv('CORE_TEST_REDIS_URL');
        if (!$url) { self::markTestSkipped('Isolated Redis not configured'); }
        $redis=new Client($url);
        $ns='core-test:'.bin2hex(random_bytes(8));
        try {
            $limiter=new RedisSlidingWindow($redis,$ns);
            self::assertTrue($limiter->consume('tenant',2,60000)->allowed);
            self::assertSame(0,$limiter->consume('tenant',2,60000)->remaining);
            $result=$limiter->consume('tenant',2,60000);
            self::assertFalse($result->allowed);
            self::assertGreaterThan(0,$result->retryAfterMs);
        } finally { $redis->del([$ns.':window:'.hash('sha256','tenant')]); }
    }
}
