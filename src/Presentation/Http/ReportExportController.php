<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Application\Reporting\ReportExport;
use App\Application\Reporting\ReportingQuery;
use App\Infrastructure\Security\PartnerAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ReportExportController
{
    public function __construct(private readonly PartnerAuthorization $authorization, private readonly ReportingQuery $query, private readonly ReportExport $export)
    {
    }

    #[Route('/api/v1/reports/export/{format}', requirements: ['format' => 'xlsx|pdf'], methods: ['GET'])]
    public function export(Request $request, string $format): Response
    {
        $role = $request->query->getString('role', 'publisher');
        $tenant = $this->authorization->resolve($request, $role, 'reports:read');
        if (null === $tenant) {
            return new JsonResponse(['detail' => 'Invalid reporting credentials.'], 401);
        }

        $rows = $this->query->daily($role, $tenant);
        $content = 'xlsx' === $format ? $this->export->xlsx($role, $rows) : $this->export->pdf($role, $rows);

        return new Response($content, 200, ['Content-Type' => 'xlsx' === $format ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'application/pdf', 'Content-Disposition' => 'attachment; filename="affiliateflow-'.$role.'.'.$format.'"', 'Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
