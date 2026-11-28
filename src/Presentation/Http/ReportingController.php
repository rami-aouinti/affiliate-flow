<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Application\Partners\PartnerService;
use App\Application\Reporting\ReportingQuery;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ReportingController
{
    public function __construct(
        private readonly PartnerService $partners,
        private readonly ReportingQuery $query,
    ) {
    }

    #[Route('/api/v1/reports/daily', methods: ['GET'])]
    public function daily(Request $request): JsonResponse
    {
        $key = $request->headers->get('X-Api-Key', '');
        $role = $request->query->getString('role', 'publisher');
        $id = match ($role) {
            'publisher' => $this->partners->publisherId($key),
            'merchant' => $this->partners->merchantId($key),
            default => null,
        };
        if (null === $id) {
            return new JsonResponse(['detail' => 'Invalid reporting credentials.'], 401);
        }

        return new JsonResponse(['role' => $role, 'items' => $this->query->daily($role, $id)], 200, ['Cache-Control' => 'no-store']);
    }
}
