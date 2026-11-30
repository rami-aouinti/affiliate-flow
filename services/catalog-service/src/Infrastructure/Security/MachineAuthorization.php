<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

final class MachineAuthorization
{
    public function __construct(private readonly \AffiliateFlow\Core\Application\Port\TokenVerifier $jwt, private readonly string $subject)
    {
    }

    public function requireFeed(Request $request): void
    {
        $header = $request->headers->get('Authorization', '');
        $identity = preg_match('/^Bearer ([^\s]+)$/iD', $header, $matches)
            ? $this->jwt->verify($matches[1]) : null;
        if ($identity === null) {
            throw new UnauthorizedHttpException('Bearer', 'Invalid service token.');
        }
        if ($this->subject === '' || $identity['subject'] !== $this->subject
            || ($identity['clientId'] ?? null) !== 'affiliate-feed-service'
            || !in_array('feed-service', $identity['roles'], true)
            || !in_array('catalog:import', $identity['scopes'], true)) {
            throw new AccessDeniedHttpException('Service identity or permission denied.');
        }
    }
}
