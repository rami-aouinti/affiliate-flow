<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Infrastructure\Security\OidcIdentity;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class IdentityController
{
    public function __construct(private readonly OidcIdentity $identity)
    {
    }

    #[Route('/api/v1/identity/me', methods: ['GET'])]
    public function me(Request $request): JsonResponse
    {
        $header = $request->headers->get('Authorization', '');
        $identity = preg_match('/^Bearer ([^\s]+)$/iD', $header, $matches) ? $this->identity->authenticate($matches[1]) : null;

        return null === $identity
            ? new JsonResponse(['detail' => 'Invalid or unavailable bearer identity.'], 401, ['WWW-Authenticate' => 'Bearer', 'Cache-Control' => 'no-store'])
            : new JsonResponse($identity, 200, ['Cache-Control' => 'no-store']);
    }
}
