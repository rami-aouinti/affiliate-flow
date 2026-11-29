<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use AffiliateFlow\Core\EventIdentifier;
use App\Application\Catalog\ProductionImport;
use App\Infrastructure\Security\MachineAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class ProductionFeedBatchController
{
    public function __construct(private readonly MachineAuthorization $machine, private readonly ProductionImport $imports)
    {
    }

    #[Route('/internal/catalog/production-batch', methods:['POST'])]
    public function submit(Request $request): JsonResponse
    {
        $this->machine->requireFeed($request);
        $id = $request->headers->get('Idempotency-Key','');
        $raw = $request->getContent();
        if (!EventIdentifier::valid($id) || strlen($raw)>4194304 || $request->getContentTypeFormat()!=='json') {
            throw new BadRequestHttpException();
        }
        try {
            $body = $request->toArray();
        } catch (\Symfony\Component\HttpFoundation\Exception\JsonException) {
            throw new BadRequestHttpException();
        }
        if (count($body)!==2 || !EventIdentifier::valid($body['merchantId']??null) || !is_array($body['rows']??null)) {
            throw new BadRequestHttpException();
        }
        // The pinned Feed service is a trusted asynchronous tenant delegate.
        // It must derive merchantId from its authenticated, persisted job.
        return new JsonResponse($this->imports->execute($body['merchantId'],$id,hash('sha256',json_encode(['rows'=>$body['rows']],JSON_THROW_ON_ERROR)),$body['rows']),200,['Cache-Control'=>'no-store']);
    }
}
