<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Cache;

use Predis\Client;

final class RedisCache implements \AffiliateFlow\Core\Application\Port\Cache
{
    public function __construct(private readonly Client $redis,private readonly string $namespace) {}
    public function get(string $key): mixed
    {
        $raw=$this->redis->get($this->namespace.':'.$key);
        return $raw===null?null:json_decode($raw,true,64,JSON_THROW_ON_ERROR);
    }
    public function put(string $key,mixed $value,int $ttl): void
    {
        if ($ttl<1) { throw new \InvalidArgumentException('TTL must be positive.'); }
        $this->redis->setex($this->namespace.':'.$key,$ttl,json_encode($value,JSON_THROW_ON_ERROR));
    }
}
