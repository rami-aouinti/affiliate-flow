<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Security;

use Predis\Client;

final class JwksProvider
{
    public function __construct(private readonly string $url, private readonly string $redisUrl)
    {
    }

    /** @return array<string, mixed>|null */
    public function keys(string $kid): ?array
    {
        $prefix = 'affiliate:jwks:'.hash('sha256', $this->url).':';
        $redis = new Client($this->redisUrl, ['exceptions' => true]);
        try {
            $cached = $this->decode($redis->get($prefix.'keys'));
            if ($this->contains($cached, $kid)) {
                return $cached;
            }

            if ($this->refreshBlocked($redis, $prefix)) {
                return null;
            }

            $owner = bin2hex(random_bytes(16));
            if ('OK' !== (string) $redis->set($prefix.'lock', $owner, 'EX', 10, 'NX')) {
                return null;
            }

            try {
                $cached = $this->decode($redis->get($prefix.'keys'));
                if ($this->contains($cached, $kid)) {
                    return $cached;
                }

                if ($this->refreshBlocked($redis, $prefix)) {
                    return null;
                }

                $fresh = $this->fetch();
                if (null === $fresh) {
                    $redis->eval("local n=redis.call('INCR',KEYS[1]); redis.call('EXPIRE',KEYS[1],120); if n>=3 then redis.call('SET',KEYS[2],'1','EX',30) end; return n", 2, $prefix.'failures', $prefix.'open');

                    return null;
                }

                $redis->setex($prefix.'keys', 300, json_encode($fresh, JSON_THROW_ON_ERROR));
                $redis->setex($prefix.'cooldown', 5, '1');
                $redis->del([$prefix.'failures', $prefix.'open']);

                return $this->contains($fresh, $kid) ? $fresh : null;
            } finally {
                $redis->eval("if redis.call('GET',KEYS[1])==ARGV[1] then return redis.call('DEL',KEYS[1]) end return 0", 1, $prefix.'lock', $owner);
            }
        } catch (\Exception) {
            // Redis outage: fetch directly from the configured trusted endpoint.
            $fresh = $this->fetch();

            return $this->contains($fresh, $kid) ? $fresh : null;
        }
    }

    /** @phpstan-impure */
    private function refreshBlocked(Client $redis, string $prefix): bool
    {
        return null !== $redis->get($prefix.'open') || null !== $redis->get($prefix.'cooldown');
    }

    /** @return array<string, mixed>|null */
    private function fetch(): ?array
    {
        $context = stream_context_create(['http' => ['timeout' => 2, 'follow_location' => 0]]);
        $body = @file_get_contents($this->url, false, $context, 0, 262144);

        return $this->decode(false === $body ? null : $body);
    }

    /** @return array<string, mixed>|null */
    private function decode(?string $body): ?array
    {
        if (null === $body) {
            return null;
        }

        try {
            $data = json_decode($body, true, 64, JSON_THROW_ON_ERROR);

            return is_array($data) && is_array($data['keys'] ?? null) && [] !== $data['keys'] ? $data : null;
        } catch (\JsonException) {
            return null;
        }
    }

    /** @param array<string, mixed>|null $keys */
    private function contains(?array $keys, string $kid): bool
    {
        if (null === $keys || !is_array($keys['keys'] ?? null)) {
            return false;
        }

        foreach ($keys['keys'] as $key) {
            if (is_array($key) && $kid === ($key['kid'] ?? null) && 'RSA' === ($key['kty'] ?? null) && 'RS256' === ($key['alg'] ?? 'RS256')) {
                return true;
            }
        }

        return false;
    }
}
