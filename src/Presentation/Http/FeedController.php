<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Application\Catalog\FeedJobs;
use App\Application\Catalog\CatalogWritesPaused;
use App\Infrastructure\Security\PartnerAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class FeedController
{
    public function __construct(private readonly FeedJobs $jobs, private readonly PartnerAuthorization $authorization)
    {
    }

    #[Route('/api/v1/feeds', methods: ['GET', 'POST'])]
    public function feeds(Request $request): JsonResponse
    {
        $merchant = $this->authorization->resolve($request, 'merchant', $request->isMethod('POST') ? 'campaigns:write' : 'campaigns:read');
        if (null === $merchant) {
            return new JsonResponse(['detail' => 'Merchant credentials required.'], 401);
        }

        if ($request->isMethod('GET')) {
            return new JsonResponse(['items' => $this->jobs->history($merchant)], 200, ['Cache-Control' => 'no-store']);
        }

        try {
            $data = $request->toArray();
            if (!is_string($data['filename'] ?? null) || !is_string($data['content'] ?? null)) {
                throw new \InvalidArgumentException('Filename and content required.');
            }

            $id = $this->jobs->enqueue($merchant, $data['filename'], $data['content']);

            return new JsonResponse(['id' => $id, 'status' => 'queued'], 202);
        } catch (CatalogWritesPaused) {
            return new JsonResponse(['detail' => 'Legacy catalog imports are temporarily paused.'], 503, ['Retry-After' => '60']);
        } catch (\InvalidArgumentException | \Symfony\Component\HttpFoundation\Exception\JsonException $exception) {
            return new JsonResponse(['detail' => 'Invalid feed or queue limit reached. Use CSV, XML or JSON up to 1 MiB.'], 400);
        }
    }
}
