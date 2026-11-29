<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Cache;

use Predis\Client;

final class RedisLock implements \AffiliateFlow\Core\Application\Port\Lock
{
    public function __construct(private readonly Client $redis) {}
    public function acquire(string $key,int $ttl=10): ?string
    {
        if ($ttl<1 || $ttl>3600 || $key==='') { throw new \InvalidArgumentException('Invalid lock.'); }
        $owner=bin2hex(random_bytes(16));
        return (string)$this->redis->set('core:lock:'.$key,$owner,'EX',$ttl,'NX')==='OK'?$owner:null;
    }
    public function release(string $key,string $owner): bool
    {
        return (int)$this->redis->eval("if redis.call('GET',KEYS[1])==ARGV[1] then return redis.call('DEL',KEYS[1]) end return 0",1,'core:lock:'.$key,$owner)===1;
    }
}
