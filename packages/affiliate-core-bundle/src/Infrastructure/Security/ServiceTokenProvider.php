<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Security;

use Symfony\Component\HttpClient\HttpClient;

final class ServiceTokenProvider implements \AffiliateFlow\Core\Application\Port\TokenProvider
{
    private string $token = '';
    private int $expiresAt = 0;

    public function __construct(private readonly string $url, private readonly string $secret, private readonly string $clientId, private readonly string $scope)
    {
    }

    public function token(): string
    {
        if ($this->token !== '' && time() < $this->expiresAt) {
            return $this->token;
        }
        if ($this->secret === '') {
            throw new \RuntimeException('OAuth client not configured.');
        }
        $started = time();
        $response = HttpClient::create()->request('POST', $this->url, [
            'auth_basic' => [$this->clientId, $this->secret],
            'body' => ['grant_type'=>'client_credentials','scope'=>$this->scope],
            'timeout'=>5,'max_duration'=>10,'max_redirects'=>0,
        ]);
        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException('Service token request failed.');
        }
        $data = $response->toArray();
        if (!is_string($data['access_token'] ?? null) || $data['access_token'] === ''
            || !is_int($data['expires_in'] ?? null) || $data['expires_in'] <= 0) {
            throw new \RuntimeException('Invalid service token response.');
        }
        $this->token = $data['access_token'];
        $this->expiresAt = $started + max(0, min(300, $data['expires_in'] - 15));

        return $this->token;
    }

    public function invalidate(): void
    {
        $this->token = '';
        $this->expiresAt = 0;
    }
}
