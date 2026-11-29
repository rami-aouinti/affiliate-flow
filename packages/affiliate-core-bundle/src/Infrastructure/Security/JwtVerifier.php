<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Security;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;

final class JwtVerifier implements \AffiliateFlow\Core\Application\Port\TokenVerifier
{
    public function __construct(
        private readonly string $issuer,
        private readonly string $audience,
        private readonly JwksProvider $jwks,
    ) {
    }

    /** @return array{subject: string, issuer: string, scopes: list<string>, roles: list<string>, clientId: string}|null */
    public function verify(string $token): ?array
    {
        if ('' === $token || strlen($token) > 16384) {
            return null;
        }

        try {
            $parts = explode('.', $token);
            if (3 !== count($parts)) {
                return null;
            }

            $header = json_decode(JWT::urlsafeB64Decode($parts[0]), true, 16, JSON_THROW_ON_ERROR);
            $kid = is_array($header) ? ($header['kid'] ?? null) : null;
            if (!is_string($kid) || '' === $kid || strlen($kid) > 128 || 'RS256' !== ($header['alg'] ?? null)) {
                return null;
            }

            $keys = $this->jwks->keys($kid);

            return null === $keys ? null : $this->verifyWithKeys($token, $keys);
        } catch (\Exception) {
            return null;
        }
    }

    /** @param array<string, mixed> $jwks
     * @return array{subject: string, issuer: string, scopes: list<string>, roles: list<string>, clientId: string}|null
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

            return ['subject' => $claims->sub, 'issuer' => $this->issuer, 'scopes' => $scopes, 'roles' => $roles, 'clientId' => is_string($claims->azp ?? null) ? $claims->azp : ''];
        } catch (\Exception) {
            return null;
        }
    }
}
