<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use AffiliateFlow\Core\EventIdentifier;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\HttpClient\HttpClient;

final class CatalogAuthorization
{
    public function __construct(private readonly \AffiliateFlow\Core\Application\Port\TokenVerifier $jwt, private readonly string $url, private readonly string $secret)
    {
    }

    public function requireMerchant(Request $request, string $scope = 'campaigns:read'): string
    {
        if (!in_array($scope, ['campaigns:read', 'catalog:read', 'catalog:write', 'feeds:read', 'feeds:write'], true)) {
            throw new \LogicException('Unsupported merchant scope.');
        }
        $headers = ['X-Catalog-Auth-Secret' => $this->secret, 'X-Catalog-Required-Scope' => $scope];
        if ($request->headers->has('Authorization')) {
            $header = $request->headers->get('Authorization', '');
            $identity = preg_match('/^Bearer ([^\s]+)$/iD', $header, $matches) ? $this->jwt->verify($matches[1]) : null;
            if (null === $identity) {
                throw new UnauthorizedHttpException('Bearer', 'Invalid bearer token.');
            }

            if (!in_array('merchant', $identity['roles'], true) || !in_array($scope, $identity['scopes'], true)) {
                throw new AccessDeniedHttpException('Required role or scope missing.');
            }

            $headers['Authorization'] = $header;
        } else {
            if (in_array($scope, ['catalog:write', 'feeds:write'], true)) {
                throw new UnauthorizedHttpException('Bearer', 'Bearer token required for writes.');
            }
            $key = $request->headers->get('X-Api-Key', '');
            if ('' === $key || strlen($key) > 1024) {
                throw new UnauthorizedHttpException('Bearer', 'Merchant credentials required.');
            }

            $headers['X-Api-Key'] = $key;
        }

        if (strlen($this->secret) < 32 || '' === $this->url) {
            throw new ServiceUnavailableHttpException(5, 'Authorization unavailable.');
        }

        try {
            $response = HttpClient::create()->request('POST', $this->url, ['headers' => $headers, 'timeout' => 3, 'max_duration' => 5, 'max_redirects' => 0]);
            $status = $response->getStatusCode();
            $body = 200 === $status ? $response->toArray(false) : [];
        } catch (\Exception) {
            throw new ServiceUnavailableHttpException(5, 'Authorization unavailable.');
        }

        if (401 === $status) {
            throw new UnauthorizedHttpException('Bearer', 'Invalid merchant credentials.');
        }

        if (403 === $status) {
            throw new AccessDeniedHttpException('Merchant access denied.');
        }

        if (200 !== $status || !EventIdentifier::valid($body['merchantId'] ?? null)) {
            throw new ServiceUnavailableHttpException(5, 'Authorization unavailable.');
        }
        return $body['merchantId'];
    }
}
