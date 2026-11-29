<?php

declare(strict_types=1);

namespace App\Infrastructure\Analytics;

use Symfony\Component\HttpClient\HttpClient;

final class ClickHouse
{
    public function __construct(private readonly string $url, private readonly string $password)
    {
    }

    public function enabled(): bool
    {
        return '' !== $this->url;
    }

    public function query(string $sql): string
    {
        if (!$this->enabled()) {
            throw new \RuntimeException('Warehouse disabled.');
        }

        return HttpClient::create()->request('POST', $this->url, [
            'auth_basic' => ['affiliate', $this->password],
            'body' => $sql,
            'timeout' => 5,
            'max_duration' => 15,
            'max_redirects' => 0,
        ])->getContent();
    }

    public function initialize(): void
    {
        $this->query('CREATE TABLE IF NOT EXISTS affiliate_events (event_id UUID, event_type String, occurred_at DateTime64(6, \'UTC\'), payload String) ENGINE = ReplacingMergeTree ORDER BY event_id');
    }
}
