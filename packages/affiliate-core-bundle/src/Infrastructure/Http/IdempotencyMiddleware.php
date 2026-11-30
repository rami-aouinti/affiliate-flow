<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Http;

use AffiliateFlow\Core\Application\Port\IdempotencyStore;
use AffiliateFlow\Core\Domain\Exception\IdempotencyConflict;
use AffiliateFlow\Core\Domain\Tenant\TenantContext;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final readonly class IdempotencyMiddleware
{
    public function __construct(private IdempotencyStore $store) {}
    /** Call AFTER authorization. Handler performs local database work only, on the store's connection. */
    public function handle(Request $request,TenantContext $tenant,string $operation,callable $handler,int $status=200): JsonResponse
    {
        $key=$request->headers->get('Idempotency-Key','');
        $body=$request->getContent();
        if (!in_array($request->getMethod(),['POST','PUT','PATCH'],true)||!preg_match('/^[A-Za-z0-9._:-]{1,128}$/D',$key)||strlen($body)>4194304||$status<200||$status>299) {
            throw new BadRequestHttpException('Invalid idempotency request.');
        }
        $hash=hash('sha256',json_encode([$request->getMethod(),$request->getRequestUri(),$request->headers->get('Content-Type',''),hash('sha256',$body)],JSON_THROW_ON_ERROR));
        try {
            $result=$this->store->execute($tenant->tenantId,$operation,$key,$hash,fn()=>['status'=>$status,'body'=>$handler()]);
        } catch (IdempotencyConflict) { throw new ConflictHttpException('Idempotency key conflict.'); }
        return new JsonResponse($result['body'],$result['status'],['Cache-Control'=>'no-store']);
    }
}
