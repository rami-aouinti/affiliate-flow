<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Cache;

use AffiliateFlow\Core\Application\Port\RateLimiter;
use AffiliateFlow\Core\Domain\Resilience\RateLimitDecision;
use Predis\Client;
final readonly class RedisSlidingWindow implements RateLimiter
{
    public function __construct(private Client $redis,private string $namespace) {}
    public function consume(string $key,int $capacity,int $windowMs): RateLimitDecision
    {
        if ($key===''||$capacity<1||$capacity>10000||$windowMs<1||$windowMs>86400000) { throw new \InvalidArgumentException('Invalid sliding window'); }
        $lua=<<<'LUA'
local t=redis.call('TIME')
local now=tonumber(t[1])*1000+math.floor(tonumber(t[2])/1000)
local window=tonumber(ARGV[2])
local capacity=tonumber(ARGV[1])
redis.call('ZREMRANGEBYSCORE',KEYS[1],'-inf',now-window)
local n=redis.call('ZCARD',KEYS[1])
if n>=capacity then
 local first=redis.call('ZRANGE',KEYS[1],0,0,'WITHSCORES')
 return {0,0,math.max(1,math.ceil(tonumber(first[2])+window-now))}
end
redis.call('ZADD',KEYS[1],now,ARGV[3])
redis.call('PEXPIRE',KEYS[1],window)
return {1,capacity-n-1,0}
LUA;
        $r=$this->redis->eval($lua,1,$this->namespace.':window:'.hash('sha256',$key),$capacity,$windowMs,bin2hex(random_bytes(16)));
        return new RateLimitDecision((int)$r[0]===1,(int)$r[1],(int)$r[2]);
    }
}
