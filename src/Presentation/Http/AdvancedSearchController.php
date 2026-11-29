<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Infrastructure\Search\ElasticSearch;
use App\Infrastructure\Security\PartnerAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class AdvancedSearchController
{
    public function __construct(
        private readonly PartnerAuthorization $authorization,
        private readonly ElasticSearch $elastic,
    ) {
    }

    #[Route('/api/v1/search/advanced', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        if (null === $this->authorization->resolve($request, 'publisher', 'offers:read')) {
            return new JsonResponse(['detail' => 'Invalid publisher credentials.'], 401);
        }

        $q = trim($request->query->getString('q'));
        $limit = $request->query->getString('limit', '20');
        $offset = $request->query->getString('offset', '0');
        $max = $request->query->getString('maxPriceMinor');
        $merchant = $request->query->getString('merchantId');
        if (mb_strlen($q) > 200 || !ctype_digit($limit) || (int) $limit < 1 || (int) $limit > 100
            || !ctype_digit($offset) || (int) $offset > 9900
            || ('' !== $max && (!ctype_digit($max) || (int) $max > 2147483647))
            || ('' !== $merchant && !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD', $merchant))
        ) {
            return new JsonResponse(['detail' => 'Invalid search parameters.'], 400);
        }

        try {
            $result = $this->elastic->search($q, (int) $limit, (int) $offset, '' === $max ? null : (int) $max, '' === $merchant ? null : $merchant);
        } catch (\Exception) {
            return new JsonResponse(['detail' => 'Advanced search unavailable; use /api/v1/offers.'], 503);
        }

        $hits = $result['hits'] ?? [];
        $items = [];
        if (is_array($hits) && is_array($hits['hits'] ?? null)) {
            foreach ($hits['hits'] as $hit) {
                if (is_array($hit) && is_array($hit['_source'] ?? null)) {
                    $items[] = $hit['_source'];
                }
            }
        }

        return new JsonResponse(['items' => $items, 'facets' => $result['aggregations'] ?? [], 'limit' => (int) $limit, 'offset' => (int) $offset]);
    }
}
