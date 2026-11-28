<?php

declare(strict_types=1);

namespace App\Application\Tracking;

final class DestinationPolicy
{
    public static function host(string $url): ?string
    {
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($url);
        if (false === $parts || 'https' !== ($parts['scheme'] ?? null) || isset($parts['user']) || isset($parts['pass']) || (isset($parts['port']) && 443 !== $parts['port'])) {
            return null;
        }

        $host = strtolower($parts['host'] ?? '');

        return self::validHost($host) ? $host : null;
    }

    public static function validHost(string $host): bool
    {
        return !filter_var($host, FILTER_VALIDATE_IP)
            && str_contains($host, '.')
            && (bool) preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?$/D', $host)
            && strlen($host) <= 253;
    }
}
