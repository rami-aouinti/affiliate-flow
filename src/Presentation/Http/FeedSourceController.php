<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Application\Catalog\FeedSources;
use App\Infrastructure\Security\PartnerAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class FeedSourceController
{
    public function __construct(private readonly FeedSources $sources, private readonly PartnerAuthorization $authorization)
    {
    }

    #[Route('/api/v1/feed-sources', methods: ['GET', 'POST'])]
    public function sources(Request $request): JsonResponse
    {
        $merchant = $this->authorization->resolve($request, 'merchant', $request->isMethod('POST') ? 'campaigns:write' : 'campaigns:read');
        if (null === $merchant) {
            return new JsonResponse(['detail' => 'Merchant credentials required.'], 401);
        }

        if ($request->isMethod('GET')) {
            return new JsonResponse(['items' => $this->sources->list($merchant)], 200, ['Cache-Control' => 'no-store']);
        }

        try {
            $data = $request->toArray();
            if (!is_string($data['name'] ?? null) || !is_string($data['url'] ?? null) || !is_string($data['format'] ?? null) || !is_int($data['intervalMinutes'] ?? null)) {
                throw new \InvalidArgumentException('Invalid source fields.');
            }

            return new JsonResponse(['id' => $this->sources->create($merchant, $data['name'], $data['url'], $data['format'], $data['intervalMinutes'])], 201);
        } catch (\InvalidArgumentException | \Symfony\Component\HttpFoundation\Exception\JsonException $exception) {
            return new JsonResponse(['detail' => $exception->getMessage()], 400);
        }
    }

    #[Route('/api/v1/feed-sources/{id}/{action}', requirements: ['id' => '[0-9a-fA-F-]{36}', 'action' => 'pause|resume|run'], methods: ['POST'])]
    public function change(Request $request, string $id, string $action): JsonResponse
    {
        $merchant = $this->authorization->resolve($request, 'merchant', 'campaigns:write');
        if (null === $merchant) {
            return new JsonResponse(['detail' => 'Merchant credentials required.'], 401);
        }

        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD', $id)) {
            return new JsonResponse(['detail' => 'Invalid source ID.'], 400);
        }

        return $this->sources->change($merchant, $id, $action)
            ? new JsonResponse(['status' => 'updated'])
            : new JsonResponse(['detail' => 'Source unavailable.'], 404);
    }
}
