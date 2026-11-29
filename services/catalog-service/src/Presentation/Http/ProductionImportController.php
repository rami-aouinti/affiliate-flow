<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use AffiliateFlow\Core\EventIdentifier;
use App\Application\Catalog\ProductionImport;
use App\Infrastructure\Security\CatalogAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class ProductionImportController
{
    public function __construct(private readonly CatalogAuthorization $auth, private readonly ProductionImport $imports)
    {
    }

    #[Route('/api/v1/catalog/imports', methods: ['POST'])]
    public function submit(Request $request): JsonResponse
    {
        $merchant = $this->auth->requireMerchant($request, 'catalog:write');
        $job = $request->headers->get('Idempotency-Key', '');
        $raw = $request->getContent();
        if (!EventIdentifier::valid($job) || strlen($raw)>4194304 || $request->getContentTypeFormat() !== 'json') {
            throw new BadRequestHttpException('JSON and UUID Idempotency-Key required; maximum 4 MiB.');
        }
        try {
            $body = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new BadRequestHttpException('Invalid JSON.');
        }
        if (!is_array($body) || array_keys($body)!==['rows'] || !is_array($body['rows'])) {
            throw new BadRequestHttpException('Only rows may be supplied. Merchant identity is derived from credentials.');
        }

        return new JsonResponse($this->imports->execute($merchant,$job,hash('sha256',$raw),$body['rows']),200,['Cache-Control'=>'no-store']);
    }

    #[Route('/api/v1/catalog/imports/{id}', methods: ['GET'])]
    public function receipt(Request $request, string $id): JsonResponse
    {
        $merchant = $this->auth->requireMerchant($request, 'catalog:read');
        if (!EventIdentifier::valid($id)) {
            throw new NotFoundHttpException('Import not found.');
        }

        return new JsonResponse($this->imports->receipt($merchant,$id),200,['Cache-Control'=>'no-store']);
    }
}
