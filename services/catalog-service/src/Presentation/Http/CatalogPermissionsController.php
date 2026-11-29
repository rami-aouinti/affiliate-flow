<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Infrastructure\Security\CatalogAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class CatalogPermissionsController
{
    public function __construct(private readonly CatalogAuthorization $authorization)
    {
    }

    #[Route('/api/v1/catalog/permissions/{permission}', methods: ['GET'], requirements: ['permission' => 'read|write|feeds-read|feeds-write'])]
    public function check(Request $request, string $permission): JsonResponse
    {
        $scope = match ($permission) {
            'read' => 'catalog:read',
            'write' => 'catalog:write',
            'feeds-read' => 'feeds:read',
            'feeds-write' => 'feeds:write',
        };
        $merchant = $this->authorization->requireMerchant($request, $scope);

        return new JsonResponse(['merchantId' => $merchant, 'scope' => $scope, 'authorized' => true], 200, ['Cache-Control' => 'no-store']);
    }
}
