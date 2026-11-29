<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use Firebase\JWT\JWT;
use Symfony\Component\HttpClient\HttpClient;

final class LiveHub
{
    public function __construct(
        private readonly string $url,
        private readonly string $publicUrl,
        private readonly string $publisherKey,
        private readonly string $subscriberKey,
    ) {
    }

    public function enabled(): bool
    {
        return '' !== $this->url;
    }

    public function publish(string $topic): void
    {
        $token = JWT::encode(['exp' => time() + 60, 'mercure' => ['publish' => ['*']]], $this->publisherKey, 'HS256');
        $response = HttpClient::create()->request('POST', $this->url, [
            'auth_bearer' => $token,
            'body' => ['topic' => $topic, 'private' => 'on', 'data' => '{"type":"refresh"}'],
            'timeout' => 3,
            'max_duration' => 5,
            'max_redirects' => 0,
        ]);
        $response->getContent();
    }

    /** @return array{url:string,topic:string,token:string,expiresIn:int} */
    public function subscription(string $topic): array
    {
        return ['url' => $this->publicUrl, 'topic' => $topic, 'token' => JWT::encode(['exp' => time() + 120, 'mercure' => ['subscribe' => [$topic]]], $this->subscriberKey, 'HS256'), 'expiresIn' => 120];
    }
}
