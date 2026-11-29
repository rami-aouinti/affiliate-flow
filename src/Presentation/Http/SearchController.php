<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Application\Search\OfferSearch;
use App\Infrastructure\Security\PartnerAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class SearchController
{
    public function __construct(
        private readonly PartnerAuthorization $authorization,
        private readonly OfferSearch $search,
    ) {
    }

    #[Route('/api/v1/offers', methods: ['GET'])]
    public function offers(Request $request): JsonResponse
    {
        if (null === $this->authorization->resolve($request, 'publisher', 'offers:read')) {
            return new JsonResponse(['detail' => 'Invalid publisher API key.'], 401);
        }

        $query = trim($request->query->getString('q'));
        $limit = $request->query->getString('limit', '20');
        $offset = $request->query->getString('offset', '0');
        $max = $request->query->getString('maxPriceMinor');
        $merchant = $request->query->getString('merchantId');
        if (mb_strlen($query) > 200 || !ctype_digit($limit) || (int) $limit < 1 || (int) $limit > 100
            || !ctype_digit($offset) || (int) $offset > 10000
            || ('' !== $max && (!ctype_digit($max) || (int) $max > 2147483647))
            || ('' !== $merchant && !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD', $merchant))
        ) {
            return new JsonResponse(['detail' => 'Invalid search parameters.'], 400);
        }

        $items = $this->search->search($query, (int) $limit, (int) $offset, '' === $max ? null : (int) $max, '' === $merchant ? null : $merchant);

        return new JsonResponse(['items' => $items, 'limit' => (int) $limit, 'offset' => (int) $offset]);
    }
}
