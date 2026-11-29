<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Application\Webhook\Webhooks;
use App\Infrastructure\Security\PartnerAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class WebhookController
{
    public function __construct(private readonly Webhooks $webhooks, private readonly PartnerAuthorization $authorization)
    {
    }

    #[Route('/api/v1/webhooks', methods: ['GET', 'POST'])]
    public function endpoints(Request $request): JsonResponse
    {
        $merchant = $this->authorization->resolve($request, 'merchant', $request->isMethod('POST') ? 'campaigns:write' : 'campaigns:read');
        if (null === $merchant) {
            return new JsonResponse(['detail' => 'Merchant credentials required.'], 401);
        }

        if ($request->isMethod('GET')) {
            return new JsonResponse($this->webhooks->history($merchant), 200, ['Cache-Control' => 'no-store']);
        }

        try {
            $data = $request->toArray();
            if (!is_string($data['url'] ?? null)) {
                throw new \InvalidArgumentException('URL required.');
            }

            return new JsonResponse($this->webhooks->create($merchant, $data['url']), 201, ['Cache-Control' => 'no-store']);
        } catch (\InvalidArgumentException | \Symfony\Component\HttpFoundation\Exception\JsonException $exception) {
            return new JsonResponse(['detail' => $exception->getMessage()], 400);
        }
    }

    #[Route('/api/v1/webhooks/{id}/pause', requirements: ['id' => '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'], methods: ['POST'])]
    public function pause(Request $request, string $id): JsonResponse
    {
        $merchant = $this->authorization->resolve($request, 'merchant', 'campaigns:write');
        if (null === $merchant) {
            return new JsonResponse(['detail' => 'Merchant credentials required.'], 401);
        }

        return $this->webhooks->pause($merchant, $id) ? new JsonResponse(['status' => 'paused']) : new JsonResponse(['detail' => 'Endpoint unavailable.'], 404);
    }
}
