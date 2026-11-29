<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Application\Fraud\FraudProcessor;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class WorkflowInternalController
{
    public function __construct(private readonly Connection $db, private readonly FraudProcessor $fraud, private readonly string $secret)
    {
    }

    #[Route('/internal/workflows/pending', methods: ['GET'])]
    public function pending(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) {
            return new JsonResponse(['detail' => 'Unauthorized.'], 401);
        }

        return new JsonResponse(['items' => $this->db->fetchFirstColumn("SELECT id FROM clicks WHERE status = 'recorded' ORDER BY recorded_at, id LIMIT 100")], 200, ['Cache-Control' => 'no-store']);
    }

    #[Route('/internal/workflows/click/{id}', requirements: ['id' => '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'], methods: ['POST'])]
    public function settle(Request $request, string $id): JsonResponse
    {
        if (!$this->authorized($request)) {
            return new JsonResponse(['detail' => 'Unauthorized.'], 401);
        }

        $this->fraud->process(1, $id);
        $status = $this->db->fetchOne('SELECT status FROM clicks WHERE id = ?', [$id]);
        if (false === $status) {
            return new JsonResponse(['detail' => 'Click unavailable.'], 404);
        }

        return new JsonResponse(['status' => $status], 200, ['Cache-Control' => 'no-store']);
    }

    private function authorized(Request $request): bool
    {
        return strlen($this->secret) >= 32 && hash_equals($this->secret, $request->headers->get('X-Workflow-Secret', ''));
    }
}
