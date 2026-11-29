<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
use Predis\Client;
use AffiliateFlow\Core\Infrastructure\Cache\RedisTokenBucket;
use AffiliateFlow\Core\Infrastructure\Cache\RedisBreakerStore;

final class RedisEnterpriseTest extends TestCase
{
    private function redis(): Client
    {
        $url=getenv('CORE_TEST_REDIS_URL');
        if (!$url) { self::markTestSkipped('Isolated Redis not configured'); }
        return new Client($url);
    }
    public function testBucketAndBreaker(): void
    {
        $redis=$this->redis();
        $namespace='core-test:'.bin2hex(random_bytes(8));
        $bucket=new RedisTokenBucket($redis,$namespace);
        self::assertTrue($bucket->consume('tenant',2,60000)->allowed);
        self::assertTrue($bucket->consume('tenant',2,60000)->allowed);
        self::assertFalse($bucket->consume('tenant',2,60000)->allowed);
        $store=new RedisBreakerStore($redis,$namespace);
        $lease=$store->acquire('service',30000);
        self::assertNotNull($lease);
        $store->complete('service',$lease,false,1,30000);
        self::assertNull($store->acquire('service',30000));
        $redis->del([$namespace.':breaker:'.hash('sha256','service'),$namespace.':bucket:'.hash('sha256','tenant')]);
    }
}
