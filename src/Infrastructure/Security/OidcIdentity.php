<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

final class OidcIdentity
{
    public function __construct(
        private readonly string $issuer,
        private readonly string $introspectionUrl,
        private readonly string $clientId,
        private readonly string $clientSecret,
    ) {
    }

    /** @return array{subject: string, issuer: string}|null */
    public function authenticate(string $token): ?array
    {
        if ('' === $token || strlen($token) > 16384) {
            return null;
        }

        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\nAuthorization: Basic ".base64_encode($this->clientId.':'.$this->clientSecret),
            'content' => http_build_query(['token' => $token, 'token_type_hint' => 'access_token']),
            'timeout' => 3,
            'follow_location' => 0,
            'ignore_errors' => true,
        ]]);
        $body = @file_get_contents($this->introspectionUrl, false, $context);
        if (false === $body) {
            return null;
        }

        $claims = json_decode($body, true);
        if (!is_array($claims) || true !== ($claims['active'] ?? null)
            || $this->issuer !== ($claims['iss'] ?? null)
            || !is_string($claims['sub'] ?? null) || '' === $claims['sub']
            || !is_int($claims['exp'] ?? null) || $claims['exp'] <= time()
        ) {
            return null;
        }

        $audience = $claims['aud'] ?? [];
        if (!in_array($this->clientId, is_array($audience) ? $audience : [$audience], true)) {
            return null;
        }

        return ['subject' => $claims['sub'], 'issuer' => $this->issuer];
    }
}
