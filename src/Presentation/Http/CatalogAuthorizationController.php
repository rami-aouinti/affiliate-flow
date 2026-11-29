<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Infrastructure\Security\PartnerAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class CatalogAuthorizationController
{
    public function __construct(private readonly PartnerAuthorization $authorization, private readonly string $secret)
    {
    }

    #[Route('/internal/authorization/catalog', methods: ['POST'])]
    public function authorize(Request $request): JsonResponse
    {
        if (strlen($this->secret) < 32 || !hash_equals($this->secret, $request->headers->get('X-Catalog-Auth-Secret', ''))) {
            return new JsonResponse(['detail' => 'Unauthorized.'], 401);
        }

        $id = $this->authorization->resolve($request, 'merchant', 'campaigns:read');

        return null === $id ? new JsonResponse(['detail' => 'Invalid merchant credentials.'], 401) : new JsonResponse(['merchantId' => $id], 200, ['Cache-Control' => 'no-store']);
    }
}
