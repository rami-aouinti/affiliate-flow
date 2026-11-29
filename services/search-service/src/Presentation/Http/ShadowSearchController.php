<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Application\Search\OfferSearch;
use App\Application\Search\SearchProjection;
use Doctrine\DBAL\Connection;
use App\Infrastructure\Security\SearchAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ShadowSearchController
{
    public function __construct(private readonly Connection $db, private readonly OfferSearch $search, private readonly SearchProjection $projection, private readonly string $secret, private readonly SearchAuthorization $authorization)
    {
    }

    #[Route('/health/live', methods: ['GET'])]
    public function live(): JsonResponse
    {
        return new JsonResponse(['status' => 'up']);
    }

    #[Route('/health/ready', methods: ['GET'])]
    public function ready(): JsonResponse
    {
        try {
            $this->db->fetchOne('SELECT count(*) FROM search_inbox');

            return new JsonResponse(['status' => 'up']);
        } catch (\Exception) {
            return new JsonResponse(['status' => 'down'], 503);
        }
    }

    #[Route('/internal/search/events', methods: ['POST'])]
    public function replay(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) {
            return new JsonResponse(['detail' => 'Unauthorized.'], 401);
        }

        if (strlen($request->getContent()) > 65536) {
            return new JsonResponse(['detail' => 'Event too large.'], 413);
        }

        try {
            return new JsonResponse(['applied' => $this->projection->apply($request->toArray())]);
        } catch (\InvalidArgumentException | \Symfony\Component\HttpFoundation\Exception\JsonException) {
            return new JsonResponse(['detail' => 'Invalid catalog event.'], 400);
        }
    }

    #[Route('/api/v1/offers', methods: ['GET'])]
    #[Route('/internal/search/offers', methods: ['GET'])]
    public function offers(Request $request): JsonResponse
    {
        if (str_starts_with($request->getPathInfo(), '/api/v1/')) {
            $this->authorization->requirePublisher($request);
        } elseif (!$this->authorized($request)) {
            return new JsonResponse(['detail' => 'Unauthorized.'], 401);
        }

        $query = trim($request->query->getString('q'));
        $limit = $request->query->getString('limit', '20');
        $offset = $request->query->getString('offset', '0');
        $max = $request->query->getString('maxPriceMinor');
        $merchant = $request->query->getString('merchantId');
        if (mb_strlen($query) > 200 || !ctype_digit($limit) || (int) $limit < 1 || (int) $limit > 100
            || !ctype_digit($offset) || (int) $offset > 10000
            || ('' !== $max && (!ctype_digit($max) || (int) $max > 2147483647))
            || ('' !== $merchant && !\AffiliateFlow\Core\EventIdentifier::valid($merchant))
        ) {
            return new JsonResponse(['detail' => 'Invalid search parameters.'], 400);
        }

        return new JsonResponse(['items' => $this->search->search($query, (int) $limit, (int) $offset, '' === $max ? null : (int) $max, '' === $merchant ? null : $merchant), 'limit' => (int) $limit, 'offset' => (int) $offset], 200, ['Cache-Control' => 'no-store']);
    }

    private function authorized(Request $request): bool
    {
        return strlen($this->secret) >= 32 && hash_equals($this->secret, $request->headers->get('X-Search-Shadow-Secret', ''));
    }
}
