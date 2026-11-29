<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Cache;

use AffiliateFlow\Core\Application\Port\BreakerStore;
use Predis\Client;

final readonly class RedisBreakerStore implements BreakerStore
{
    public function __construct(private Client $redis,private string $namespace) {}
    private function key(string $key): string { return $this->namespace.':breaker:'.hash('sha256',$key); }
    public function acquire(string $key,int $cooldownMs): ?string
    {
        $token=bin2hex(random_bytes(16));
        $lua=<<<'LUA'
local t=redis.call('TIME')
local now=tonumber(t[1])*1000+math.floor(tonumber(t[2])/1000)
local open=tonumber(redis.call('HGET',KEYS[1],'open') or '0')
local generation=redis.call('HGET',KEYS[1],'generation') or ARGV[1]
redis.call('HSETNX',KEYS[1],'generation',generation)
if open>now then return false end
if open>0 then
 local untilAt=tonumber(redis.call('HGET',KEYS[1],'probe_until') or '0')
 if untilAt>now then return false end
 redis.call('HSET',KEYS[1],'probe',ARGV[1],'probe_until',now+tonumber(ARGV[2]))
 return 'probe:'..ARGV[1]
end
redis.call('PEXPIRE',KEYS[1],86400000)
return 'normal:'..generation
LUA;
        $result=$this->redis->eval($lua,1,$this->key($key),$token,$cooldownMs);
        return is_string($result)?$result:null;
    }
    public function complete(string $key,string $lease,bool $success,int $threshold,int $cooldownMs): void
    {
        $lua=<<<'LUA'
local t=redis.call('TIME')
local now=tonumber(t[1])*1000+math.floor(tonumber(t[2])/1000)
local open=tonumber(redis.call('HGET',KEYS[1],'open') or '0')
local generation=redis.call('HGET',KEYS[1],'generation')
local probe=redis.call('HGET',KEYS[1],'probe')
local isprobe=probe and ARGV[1]=='probe:'..probe and tonumber(redis.call('HGET',KEYS[1],'probe_until') or '0')>now
if not isprobe and (open>0 or not generation or ARGV[1]~='normal:'..generation) then return 0 end
if ARGV[2]=='1' then
 if isprobe then redis.call('HSET',KEYS[1],'open',0,'generation',ARGV[5]); redis.call('HDEL',KEYS[1],'probe','probe_until') end
 redis.call('HSET',KEYS[1],'failures',0)
else
 local n=redis.call('HINCRBY',KEYS[1],'failures',1)
 if isprobe or n>=tonumber(ARGV[3]) then
  redis.call('HSET',KEYS[1],'open',now+tonumber(ARGV[4]),'generation',ARGV[5])
  redis.call('HDEL',KEYS[1],'probe','probe_until')
 end
end
redis.call('PEXPIRE',KEYS[1],math.max(86400000,tonumber(ARGV[4])*4))
return 1
LUA;
        $this->redis->eval($lua,1,$this->key($key),$lease,$success?'1':'0',$threshold,$cooldownMs,bin2hex(random_bytes(16)));
    }
}
