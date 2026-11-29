<?php

declare(strict_types=1);

namespace App\Infrastructure\Import;

use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;

final class RemoteFeedFetcher
{
    public function __construct(private readonly string $allowedHosts)
    {
    }

    public function validate(string $url): void
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $allowed = array_map('trim', explode(',', strtolower($this->allowedHosts)));
        if (false === $parts || strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $url)
            || 'https' !== ($parts['scheme'] ?? null) || !preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/D', $host)
            || !in_array($host, $allowed, true) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['fragment']) || isset($parts['query']) || 443 !== ($parts['port'] ?? 443)
        ) {
            throw new \InvalidArgumentException('Use an approved public HTTPS feed host, without credentials or query parameters.');
        }
    }

    public function fetch(string $url): string
    {
        $this->validate($url);
        $client = new NoPrivateNetworkHttpClient(HttpClient::create());
        $response = $client->request('GET', $url, [
            'max_redirects' => 0,
            'timeout' => 5,
            'max_duration' => 15,
            'buffer' => false,
            'headers' => ['Accept' => 'text/csv, application/json, application/xml, text/xml, text/plain'],
        ]);
        if (200 !== $response->getStatusCode()) {
            $response->cancel();
            throw new \RuntimeException('Remote feed returned a non-success status.');
        }

        $content = '';
        try {
            foreach ($client->stream($response) as $chunk) {
                if ($chunk->isTimeout()) {
                    throw new \RuntimeException('Remote feed timed out.');
                }

                $content .= $chunk->getContent();
                if (strlen($content) > 1048576) {
                    throw new \RuntimeException('Remote feed exceeds 1 MiB.');
                }
            }
        } finally {
            $response->cancel();
        }

        return $content;
    }
}
