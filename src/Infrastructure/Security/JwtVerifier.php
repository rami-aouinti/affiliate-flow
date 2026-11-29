<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;

final class JwtVerifier
{
    public function __construct(
        private readonly string $issuer,
        private readonly string $audience,
        private readonly string $jwksUrl,
    ) {
    }

    /** @return array{subject: string, issuer: string, scopes: list<string>, roles: list<string>}|null */
    public function verify(string $token): ?array
    {
        if ('' === $token || strlen($token) > 16384) {
            return null;
        }

        $context = stream_context_create(['http' => ['timeout' => 3, 'follow_location' => 0]]);
        $body = @file_get_contents($this->jwksUrl, false, $context, 0, 262144);
        if (false === $body) {
            return null;
        }

        try {
            $jwks = json_decode($body, true, 64, JSON_THROW_ON_ERROR);
            if (!is_array($jwks)) {
                return null;
            }

            return $this->verifyWithKeys($token, $jwks);
        } catch (\Exception) {
            return null;
        }
    }

    /** @param array<string, mixed> $jwks
     * @return array{subject: string, issuer: string, scopes: list<string>, roles: list<string>}|null
     */
    public function verifyWithKeys(string $token, array $jwks): ?array
    {
        try {
            $keys = JWK::parseKeySet($jwks, 'RS256');
            $keys = array_filter($keys, static fn ($key): bool => 'RS256' === $key->getAlgorithm());
            $claims = JWT::decode($token, $keys);
            $aud = $claims->aud ?? [];
            if ($this->issuer !== ($claims->iss ?? null)
                || !in_array($this->audience, is_array($aud) ? $aud : [$aud], true)
                || !is_string($claims->sub ?? null) || '' === $claims->sub
                || !is_int($claims->exp ?? null) || $claims->exp <= time()
                || 'Bearer' !== ($claims->typ ?? null)
            ) {
                return null;
            }

            $scopes = is_string($claims->scope ?? null) ? explode(' ', $claims->scope) : [];
            $realmRoles = $claims->realm_access->roles ?? [];
            $roles = is_array($realmRoles) ? array_values(array_filter($realmRoles, 'is_string')) : [];

            return ['subject' => $claims->sub, 'issuer' => $this->issuer, 'scopes' => $scopes, 'roles' => $roles];
        } catch (\Exception) {
            return null;
        }
    }
}
