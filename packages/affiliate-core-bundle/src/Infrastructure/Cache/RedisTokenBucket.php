<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Cache;

use AffiliateFlow\Core\Application\Port\RateLimiter;
use AffiliateFlow\Core\Domain\Resilience\RateLimitDecision;
use Predis\Client;

final readonly class RedisTokenBucket implements RateLimiter
{
    public function __construct(private Client $redis,private string $namespace) {}
    public function consume(string $key,int $capacity,int $windowMs): RateLimitDecision
    {
        if ($key===''||$capacity<1||$capacity>1000000||$windowMs<1||$windowMs>86400000) {
            throw new \InvalidArgumentException('Invalid token bucket configuration.');
        }
        $lua=<<<'LUA'
local t=redis.call('TIME')
local now=tonumber(t[1])*1000+math.floor(tonumber(t[2])/1000)
local capacity=tonumber(ARGV[1])
local window=tonumber(ARGV[2])
local state=redis.call('HMGET',KEYS[1],'tokens','at')
local tokens=math.min(capacity,(tonumber(state[1]) or capacity)+math.max(0,now-(tonumber(state[2]) or now))*capacity/window)
local allowed=0
local retry=0
if tokens>=1 then tokens=tokens-1; allowed=1 else retry=math.ceil((1-tokens)*window/capacity) end
redis.call('HSET',KEYS[1],'tokens',tokens,'at',now)
redis.call('PEXPIRE',KEYS[1],window*2)
return {allowed,math.floor(tokens),retry}
LUA;
        $result=$this->redis->eval($lua,1,$this->namespace.':bucket:'.hash('sha256',$key),$capacity,$windowMs);
        return new RateLimitDecision((int)$result[0]===1,(int)$result[1],(int)$result[2]);
    }
}
