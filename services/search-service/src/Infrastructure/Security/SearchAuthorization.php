<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use AffiliateFlow\Core\EventIdentifier;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\HttpClient\HttpClient;

final class SearchAuthorization
{
    public function __construct(private readonly \AffiliateFlow\Core\Application\Port\TokenVerifier $jwt, private readonly string $url, private readonly string $secret)
    {
    }

    public function requirePublisher(Request $request): void
    {
        $headers = ['X-Search-Auth-Secret' => $this->secret];
        if ($request->headers->has('Authorization')) {
            $header = $request->headers->get('Authorization', '');
            $identity = preg_match('/^Bearer ([^\s]+)$/iD', $header, $matches) ? $this->jwt->verify($matches[1]) : null;
            if (null === $identity) {
                throw new UnauthorizedHttpException('Bearer', 'Invalid bearer token.');
            }

            if (!in_array('publisher', $identity['roles'], true) || !in_array('offers:read', $identity['scopes'], true)) {
                throw new AccessDeniedHttpException('Required role or scope missing.');
            }

            $headers['Authorization'] = $header;
        } else {
            $key = $request->headers->get('X-Api-Key', '');
            if ('' === $key || strlen($key) > 1024) {
                throw new UnauthorizedHttpException('Bearer', 'Publisher credentials required.');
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
            throw new UnauthorizedHttpException('Bearer', 'Invalid publisher credentials.');
        }

        if (403 === $status) {
            throw new AccessDeniedHttpException('Publisher access denied.');
        }

        if (200 !== $status || !EventIdentifier::valid($body['publisherId'] ?? null)) {
            throw new ServiceUnavailableHttpException(5, 'Authorization unavailable.');
        }
    }
}
