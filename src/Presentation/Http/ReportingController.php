<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Application\Reporting\ReportingQuery;
use App\Infrastructure\Security\PartnerAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ReportingController
{
    public function __construct(
        private readonly PartnerAuthorization $authorization,
        private readonly ReportingQuery $query,
    ) {
    }

    #[Route('/api/v1/reports/daily', methods: ['GET'])]
    public function daily(Request $request): JsonResponse
    {
        $role = $request->query->getString('role', 'publisher');
        $id = match ($role) {
            'publisher' => $this->authorization->resolve($request, 'publisher', 'reports:read'),
            'merchant' => $this->authorization->resolve($request, 'merchant', 'reports:read'),
            default => null,
        };
        if (null === $id) {
            return new JsonResponse(['detail' => 'Invalid reporting credentials.'], 401);
        }

        return new JsonResponse(['role' => $role, 'items' => $this->query->daily($role, $id)], 200, ['Cache-Control' => 'no-store']);
    }
}
