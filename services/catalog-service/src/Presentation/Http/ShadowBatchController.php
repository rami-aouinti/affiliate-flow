<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use AffiliateFlow\Core\EventIdentifier;
use App\Application\Catalog\CatalogService;
use Doctrine\DBAL\Connection;
use App\Infrastructure\Security\MachineAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ShadowBatchController
{
    private const MERCHANT = '00000000-0000-4000-8000-000000000101';

    public function __construct(private readonly Connection $db, private readonly CatalogService $catalog, private readonly string $secret, private readonly MachineAuthorization $machine, private readonly string $authMode)
    {
    }

    #[Route('/internal/catalog/shadow-batch', methods: ['POST'])]
    public function import(Request $request): JsonResponse
    {
        if ($this->authMode === 'oauth' || $request->headers->has('Authorization')) {
            $this->machine->requireFeed($request);
        } elseif ($this->authMode !== 'shared' || strlen($this->secret) < 32 || !hash_equals($this->secret, $request->headers->get('X-Feed-Catalog-Secret', ''))) {
            return new JsonResponse(['detail'=>'Unauthorized'], 401);
        }
        $id = $request->headers->get('Idempotency-Key', '');
        $raw = $request->getContent();
        if (!EventIdentifier::valid($id) || strlen($raw)>4194304) {
            return new JsonResponse(['detail'=>'Invalid batch'], 400);
        }
        try {
            $body = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return new JsonResponse(['detail'=>'Invalid JSON'], 400);
        }
        if (!is_array($body) || ($body['merchantId'] ?? null)!==self::MERCHANT || !is_array($body['rows'] ?? null)
            || !array_is_list($body['rows']) || count($body['rows'])<1 || count($body['rows'])>1000) {
            return new JsonResponse(['detail'=>'Invalid shadow batch'], 400);
        }
        $hash = hash('sha256', $raw);
        return $this->db->transactional(function (Connection $db) use ($id,$body,$hash): JsonResponse {
            // Serialize receipt creation, including concurrent retries of a previously unseen job.
            $db->executeStatement('SELECT pg_advisory_xact_lock(hashtextextended(CAST(? AS text), 0))', [$id]);
            $receipt = $db->fetchAssociative('SELECT request_hash,accepted,rejected FROM catalog_feed_receipts WHERE job_id=?', [$id]);
            if ($receipt !== false) {
                if (!hash_equals((string)$receipt['request_hash'], $hash)) {
                    return new JsonResponse(['detail'=>'Idempotency conflict'], 409);
                }
                return new JsonResponse(['accepted'=>(int)$receipt['accepted'],'rejected'=>(int)$receipt['rejected']]);
            }
            $db->executeStatement('INSERT INTO merchants (id,name) VALUES (?,?) ON CONFLICT(id) DO NOTHING', [self::MERCHANT,'Demo Catalog']);
            $accepted = $rejected = 0;
            foreach ($body['rows'] as $row) {
                try {
                    if (!is_array($row)) {
                        throw new \InvalidArgumentException('Invalid row');
                    }
                    $this->catalog->upsert(self::MERCHANT,$row);
                    ++$accepted;
                } catch (\InvalidArgumentException) {
                    ++$rejected;
                }
            }
            $db->insert('catalog_feed_receipts',['job_id'=>$id,'request_hash'=>$hash,'accepted'=>$accepted,'rejected'=>$rejected]);
            return new JsonResponse(['accepted'=>$accepted,'rejected'=>$rejected]);
        });
    }
}
