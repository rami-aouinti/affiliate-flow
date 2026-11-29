<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Storage;

use Aws\S3\S3Client;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use League\Flysystem\Filesystem;

final class FeedObjectStorage implements \AffiliateFlow\Core\Application\Port\ObjectStorage
{
    public function __construct(
        private readonly string $endpoint,
        private readonly string $accessKey,
        private readonly string $secretKey,
        private readonly string $bucket,
    ) {
    }

    private function client(): S3Client
    {
        return new S3Client([
            'version' => 'latest',
            'region' => 'us-east-1',
            'endpoint' => $this->endpoint,
            'use_path_style_endpoint' => true,
            'credentials' => ['key' => $this->accessKey, 'secret' => $this->secretKey],
            'http' => ['connect_timeout' => 2, 'timeout' => 10],
            'retries' => 1,
        ]);
    }

    public function initialize(): void
    {
        if ('' === $this->endpoint) {
            throw new \RuntimeException('Object storage is disabled.');
        }

        $client = $this->client();
        if (!$client->doesBucketExistV2($this->bucket)) {
            $client->createBucket(['Bucket' => $this->bucket]);
        }
    }

    public function enabled(): bool
    {
        return '' !== $this->endpoint;
    }

    private function filesystem(): Filesystem
    {
        if (!$this->enabled()) {
            throw new \RuntimeException('Object storage is disabled.');
        }

        return new Filesystem(new AwsS3V3Adapter($this->client(), $this->bucket));
    }

    public function write(string $key, string $content): void
    {
        $this->filesystem()->write($key, $content);
    }

    public function read(string $key): string
    {
        return $this->filesystem()->read($key);
    }
}
