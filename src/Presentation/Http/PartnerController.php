<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Application\Partners\PartnerService;
use App\Infrastructure\Security\PartnerAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class PartnerController
{
    public function __construct(
        private readonly PartnerService $partners,
        private readonly PartnerAuthorization $authorization,
    ) {
    }

    #[Route('/api/v1/campaigns', methods: ['GET'])]
    public function campaigns(Request $request): JsonResponse
    {
        $merchant = $this->merchant($request);

        return null === $merchant ? $this->problem(401, 'Invalid merchant API key.') : new JsonResponse(['items' => $this->partners->campaigns($merchant)]);
    }

    #[Route('/api/v1/campaigns', methods: ['POST'])]
    public function createCampaign(Request $request): JsonResponse
    {
        $merchant = $this->merchant($request);
        if (null === $merchant) {
            return $this->problem(401, 'Invalid merchant API key.');
        }

        try {
            $data = $this->body($request);
            $name = $data['name'] ?? null;
            if (!is_string($name) || '' === trim($name) || mb_strlen($name) > 200) {
                throw new \InvalidArgumentException('A valid campaign name is required.');
            }

            $id = $this->partners->createCampaign(
                $merchant,
                trim($name),
                $this->integer($data, 'cpcMinor'),
                $this->integer($data, 'publisherMinor'),
            );

            return new JsonResponse(['id' => $id], 201);
        } catch (\InvalidArgumentException $exception) {
            return $this->problem(400, $exception->getMessage());
        }
    }

    #[Route('/api/v1/campaigns/{id}', requirements: ['id' => '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'], methods: ['GET'])]
    public function campaign(Request $request, string $id): JsonResponse
    {
        $merchant = $this->merchant($request);
        if (null === $merchant) {
            return $this->problem(401, 'Invalid merchant API key.');
        }

        $row = $this->partners->campaign($merchant, $id);

        return null === $row ? $this->problem(404, 'Campaign not found.') : new JsonResponse($row);
    }

    #[Route('/api/v1/campaigns/{id}/deposits', requirements: ['id' => '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'], methods: ['POST'])]
    public function deposit(Request $request, string $id): JsonResponse
    {
        $merchant = $this->merchant($request);
        if (null === $merchant) {
            return $this->problem(401, 'Invalid merchant API key.');
        }

        try {
            $this->partners->deposit(
                $merchant,
                $id,
                $this->integer($this->body($request), 'amountMinor'),
                $request->headers->get('Idempotency-Key', ''),
            );

            return new JsonResponse($this->partners->campaign($merchant, $id));
        } catch (\InvalidArgumentException $exception) {
            return $this->problem(400, $exception->getMessage());
        } catch (\DomainException $exception) {
            return $this->problem(404, $exception->getMessage());
        } catch (\LogicException $exception) {
            return $this->problem(409, $exception->getMessage());
        }
    }

    #[Route('/api/v1/campaigns/{id}/status', requirements: ['id' => '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'], methods: ['POST'])]
    public function transition(Request $request, string $id): JsonResponse
    {
        $merchant = $this->merchant($request);
        if (null === $merchant) {
            return $this->problem(401, 'Invalid merchant API key.');
        }

        try {
            $status = $this->body($request)['status'] ?? null;
            if (!is_string($status) || !in_array($status, ['active', 'paused', 'closed'], true)) {
                throw new \InvalidArgumentException('Invalid status.');
            }

            $this->partners->transition($merchant, $id, $status);

            return new JsonResponse($this->partners->campaign($merchant, $id));
        } catch (\InvalidArgumentException $exception) {
            return $this->problem(400, $exception->getMessage());
        } catch (\DomainException $exception) {
            return $this->problem(404, $exception->getMessage());
        } catch (\LogicException $exception) {
            return $this->problem(409, $exception->getMessage());
        }
    }

    #[Route('/api/v1/publishers/me', methods: ['GET'])]
    public function publisher(Request $request): JsonResponse
    {
        $id = $this->authorization->resolve($request, 'publisher', 'offers:read');

        return null === $id ? $this->problem(401, 'Invalid publisher API key.') : new JsonResponse(['id' => $id]);
    }

    #[Route('/api/v1/publishers/me/rotate-key', methods: ['POST'])]
    public function rotate(Request $request): JsonResponse
    {
        $old = $request->headers->get('X-Api-Key', '');
        $id = $this->partners->publisherId($old);
        $key = null === $id ? null : $this->partners->rotateKey($id, $old);

        return null === $key
            ? $this->problem(401, 'Invalid publisher API key.')
            : new JsonResponse(['apiKey' => $key], 200, ['Cache-Control' => 'no-store']);
    }

    private function merchant(Request $request): ?string
    {
        return $this->authorization->resolve($request, 'merchant', $request->isMethod('GET') ? 'campaigns:read' : 'campaigns:write');
    }

    /** @return array<string, mixed> */
    private function body(Request $request): array
    {
        $data = json_decode($request->getContent(), true);
        if (!is_array($data) || array_is_list($data)) {
            throw new \InvalidArgumentException('Expected a JSON object.');
        }

        return $data;
    }

    /** @param array<string, mixed> $data */
    private function integer(array $data, string $field): int
    {
        $value = $data[$field] ?? null;
        if (!is_int($value) || $value < 0 || $value > 2147483647) {
            throw new \InvalidArgumentException('Invalid '.$field.'.');
        }

        return $value;
    }

    private function problem(int $status, string $detail): JsonResponse
    {
        return new JsonResponse(
            ['type' => 'about:blank', 'title' => \Symfony\Component\HttpFoundation\Response::$statusTexts[$status], 'status' => $status, 'detail' => $detail],
            $status,
            ['Content-Type' => 'application/problem+json'],
        );
    }
}
