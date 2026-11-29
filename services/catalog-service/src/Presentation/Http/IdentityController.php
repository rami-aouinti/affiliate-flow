<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Infrastructure\Security\CatalogAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class IdentityController
{
    public function __construct(private readonly CatalogAuthorization $authorization)
    {
    }

    #[Route('/api/v1/catalog/me', methods: ['GET'])]
    public function me(Request $request): JsonResponse
    {
        return new JsonResponse(['merchantId' => $this->authorization->requireMerchant($request)], 200, ['Cache-Control' => 'no-store']);
    }
}
