<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Infrastructure\Import\RemoteFeedFetcher;
use PHPUnit\Framework\TestCase;

final class RemoteFeedFetcherTest extends TestCase
{
    public function testApprovedHttpsHost(): void
    {
        (new RemoteFeedFetcher('feeds.example.com'))->validate('https://feeds.example.com/catalog.csv');
        $this->addToAssertionCount(1);
    }

    public function testUnapprovedHostRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new RemoteFeedFetcher('feeds.example.com'))->validate('https://other.example.com/catalog.csv');
    }

    public function testQueryRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new RemoteFeedFetcher('feeds.example.com'))->validate('https://feeds.example.com/catalog.csv?token=secret');
    }

    public function testHttpRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new RemoteFeedFetcher('feeds.example.com'))->validate('http://feeds.example.com/catalog.csv');
    }
}
