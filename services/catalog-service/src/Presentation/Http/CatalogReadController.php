<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use AffiliateFlow\Core\EventIdentifier;
use App\Application\Catalog\CatalogQuery;
use App\Infrastructure\Security\CatalogAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class CatalogReadController
{
    public function __construct(private readonly CatalogAuthorization $auth, private readonly CatalogQuery $catalog)
    {
    }

    #[Route('/api/v1/catalog/offers', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $merchant = $this->auth->requireMerchant($request);
        $q = trim($request->query->getString('q'));
        $limit = $request->query->getString('limit', '20');
        $offset = $request->query->getString('offset', '0');
        $max = $request->query->getString('maxPriceMinor');
        if ($request->query->has('merchantId') || mb_strlen($q) > 200
            || !ctype_digit($limit) || (int) $limit < 1 || (int) $limit > 100
            || !ctype_digit($offset) || (int) $offset > 10000
            || ($max !== '' && (!ctype_digit($max) || (int) $max > 2147483647))) {
            throw new BadRequestHttpException('Invalid catalog query.');
        }
        $items = $this->catalog->offers($merchant, $q, (int) $limit, (int) $offset, $max === '' ? null : (int) $max);
        return new JsonResponse(['items' => $items, 'limit' => (int) $limit, 'offset' => (int) $offset], 200, ['Cache-Control' => 'no-store']);
    }

    #[Route('/api/v1/catalog/offers/{id}', methods: ['GET'])]
    public function get(Request $request, string $id): JsonResponse
    {
        $merchant = $this->auth->requireMerchant($request);
        $offer = EventIdentifier::valid($id) ? $this->catalog->offer($merchant, $id) : false;
        if ($offer === false) {
            throw new NotFoundHttpException('Offer not found.');
        }
        return new JsonResponse($offer, 200, ['Cache-Control' => 'no-store']);
    }

    #[Route('/api/v1/catalog/offers/{id}/price-history', methods: ['GET'])]
    public function history(Request $request, string $id): JsonResponse
    {
        $merchant = $this->auth->requireMerchant($request);
        if (!EventIdentifier::valid($id) || $this->catalog->offer($merchant, $id) === false) {
            throw new NotFoundHttpException('Offer not found.');
        }
        return new JsonResponse(['offerId' => $id, 'items' => $this->catalog->history($merchant, $id)], 200, ['Cache-Control' => 'no-store']);
    }
}
