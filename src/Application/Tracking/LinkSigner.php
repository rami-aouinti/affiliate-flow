<?php

declare(strict_types=1);

namespace App\Application\Tracking;

final class LinkSigner
{
    public function __construct(private readonly string $secret)
    {
        if (strlen($secret) < 32) {
            throw new \InvalidArgumentException('Tracking secret must contain at least 32 bytes.');
        }
    }

    public function sign(string $id): string
    {
        return $id.'.'.hash_hmac('sha256', 'tracking:v1:'.$id, $this->secret);
    }

    public function verify(string $token): ?string
    {
        if (!preg_match('/^([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})\.[0-9a-f]{64}$/D', $token, $matches)) {
            return null;
        }

        return hash_equals($this->sign($matches[1]), $token) ? $matches[1] : null;
    }
}
