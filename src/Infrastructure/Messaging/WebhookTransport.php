<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;

final class WebhookTransport
{
    public function __construct(private readonly string $allowedHosts)
    {
    }

    public function validate(string $url): void
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (false === $parts || strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $url)
            || 'https' !== ($parts['scheme'] ?? null) || !preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/D', $host)
            || !in_array($host, array_map('trim', explode(',', strtolower($this->allowedHosts))), true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || 443 !== ($parts['port'] ?? 443)
        ) {
            throw new \InvalidArgumentException('Use an operator-approved HTTPS webhook URL.');
        }
    }

    public static function signature(string $secret, string $timestamp, string $id, string $body): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$id.'.'.$body, $secret);
    }

    public function send(string $url, string $secret, string $id, string $body): int
    {
        $this->validate($url);
        $timestamp = (string) time();
        $client = new NoPrivateNetworkHttpClient(HttpClient::create());
        $response = $client->request('POST', $url, [
            'headers' => [
                'Content-Type' => 'application/json',
                'X-Affiliate-Delivery' => $id,
                'X-Affiliate-Timestamp' => $timestamp,
                'X-Affiliate-Signature' => 'sha256='.self::signature($secret, $timestamp, $id, $body),
            ],
            'body' => $body,
            'timeout' => 3,
            'max_duration' => 5,
            'max_redirects' => 0,
            'buffer' => false,
        ]);

        try {
            return $response->getStatusCode();
        } finally {
            $response->cancel();
        }
    }
}
