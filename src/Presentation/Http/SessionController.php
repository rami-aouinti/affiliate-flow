<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Infrastructure\Security\JwtVerifier;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class SessionController
{
    public function __construct(private readonly JwtVerifier $jwt)
    {
    }

    #[Route('/api/v1/session/me', methods: ['GET'])]
    public function me(Request $request): JsonResponse
    {
        $header = $request->headers->get('Authorization', '');
        $identity = preg_match('/^Bearer ([^\\s]+)$/iD', $header, $matches) ? $this->jwt->verify($matches[1]) : null;
        if (null === $identity) {
            return new JsonResponse(['detail' => 'Invalid bearer token.'], 401);
        }

        return new JsonResponse(['subject' => $identity['subject'], 'roles' => array_values(array_intersect($identity['roles'], ['merchant', 'publisher', 'platform-admin']))], 200, ['Cache-Control' => 'no-store']);
    }
}
