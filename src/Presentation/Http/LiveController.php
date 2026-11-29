<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Infrastructure\Messaging\LiveHub;
use App\Infrastructure\Security\PartnerAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class LiveController
{
    public function __construct(private readonly LiveHub $hub, private readonly PartnerAuthorization $authorization)
    {
    }

    #[Route('/api/v1/live/subscription', methods: ['GET'])]
    public function subscription(Request $request): JsonResponse
    {
        $role = $request->query->getString('role', 'merchant');
        if (!in_array($role, ['merchant', 'publisher'], true)) {
            return new JsonResponse(['detail' => 'Invalid role.'], 400);
        }

        $tenant = $this->authorization->resolve($request, $role, 'reports:read');
        if (null === $tenant) {
            return new JsonResponse(['detail' => 'Credentials required.'], 401);
        }

        if (!$this->hub->enabled()) {
            return new JsonResponse(['detail' => 'Live updates disabled.'], 503);
        }

        return new JsonResponse($this->hub->subscription('https://affiliateflow.local/'.$role.'/'.$tenant), 200, ['Cache-Control' => 'no-store']);
    }
}
