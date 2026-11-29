<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Application\Search\ProductComparison;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ProductComparisonController
{
    public function __construct(
        private readonly string $secret,
        private readonly ProductComparison $comparison,
    ) {
    }

    #[Route('/internal/search/products/{ean}/compare', requirements: ['ean' => '[0-9]{13}'], methods: ['GET'])]
    public function compare(Request $request, string $ean): JsonResponse
    {
        if (strlen($this->secret) < 32 || !hash_equals($this->secret, $request->headers->get('X-Search-Shadow-Secret', ''))) {
            return new JsonResponse(['detail' => 'Invalid publisher credentials.'], 401);
        }

        return new JsonResponse($this->comparison->compare($ean));
    }

    #[Route('/internal/search/products/{ean}/price-history', requirements: ['ean' => '[0-9]{13}'], methods: ['GET'])]
    public function history(Request $request, string $ean): JsonResponse
    {
        if (strlen($this->secret) < 32 || !hash_equals($this->secret, $request->headers->get('X-Search-Shadow-Secret', ''))) {
            return new JsonResponse(['detail' => 'Invalid publisher credentials.'], 401);
        }

        return new JsonResponse(['ean' => $ean, 'items' => $this->comparison->history($ean)]);
    }
}
