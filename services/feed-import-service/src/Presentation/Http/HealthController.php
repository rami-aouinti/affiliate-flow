<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class HealthController
{
    public function __construct(private readonly Connection $db) {}

    #[Route('/health/live', methods: ['GET'])]
    public function live(): JsonResponse
    {
        return new JsonResponse(['status' => 'up']);
    }

    #[Route('/health/ready', methods: ['GET'])]
    public function ready(): JsonResponse
    {
        try {
            $this->db->fetchOne('SELECT 1 FROM feed_jobs LIMIT 1');
            return new JsonResponse(['status' => 'up']);
        } catch (\Exception) {
            return new JsonResponse(['status' => 'down'], 503);
        }
    }
}
