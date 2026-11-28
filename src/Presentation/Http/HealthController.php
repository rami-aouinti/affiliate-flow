<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Infrastructure\Health\DependencyProbeInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class HealthController
{
    #[Route('/health/live', name: 'health_live', methods: ['GET'])]
    public function live(): JsonResponse
    {
        return new JsonResponse(['status' => 'up']);
    }

    #[Route('/health/ready', name: 'health_ready', methods: ['GET'])]
    public function ready(DependencyProbeInterface $probe): JsonResponse
    {
        $checks = $probe->check();
        $ready = $checks['postgres'] && $checks['rabbitmq'];

        return new JsonResponse(['status' => $ready ? 'up' : 'down', 'checks' => $checks], $ready ? 200 : 503);
    }
}
