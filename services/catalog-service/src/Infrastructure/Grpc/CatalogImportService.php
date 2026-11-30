<?php
declare(strict_types=1);
namespace App\Infrastructure\Grpc;
use AffiliateFlow\Rpc\Catalog\V1\ImportBatchRequest;
use AffiliateFlow\Rpc\Catalog\V1\ImportBatchResponse;
use App\Kernel;
use Spiral\RoadRunner\GRPC\ContextInterface;
use Spiral\RoadRunner\GRPC\Exception\GRPCException;
use Spiral\RoadRunner\GRPC\StatusCode;
use Symfony\Component\HttpFoundation\Request;

final class CatalogImportService implements CatalogImportInterface
{
    public function ImportBatch(ContextInterface $ctx,ImportBatchRequest $request): ImportBatchResponse
    {
        $auth=$ctx->getValue('authorization');
        if (is_array($auth)&&count($auth)===1) { $auth=reset($auth); }
        if (!is_string($auth)||!preg_match('/^Bearer [^\s]+$/iD',$auth)||strlen($auth)>16400) {
            throw new GRPCException('Authentication required',StatusCode::UNAUTHENTICATED);
        }
        $rows=$request->getRowsJson();$merchant=$request->getMerchantId();$id=$request->getJobId();
        if (strlen($rows)>4194000||!\AffiliateFlow\Core\EventIdentifier::valid($merchant)||!\AffiliateFlow\Core\EventIdentifier::valid($id)) {
            throw new GRPCException('Invalid batch',StatusCode::INVALID_ARGUMENT);
        }
        try { $parsed=json_decode($rows,true,64,JSON_THROW_ON_ERROR); }
        catch (\JsonException) { throw new GRPCException('Invalid rows',StatusCode::INVALID_ARGUMENT); }
        if (!is_array($parsed)||!array_is_list($parsed)||count($parsed)<1||count($parsed)>1000) {
            throw new GRPCException('Invalid rows',StatusCode::INVALID_ARGUMENT);
        }
        $shadow=$merchant==='00000000-0000-4000-8000-000000000101';
        $body=json_encode(['merchantId'=>$merchant,'rows'=>$parsed],JSON_THROW_ON_ERROR);
        $http=Request::create($shadow?'/internal/catalog/shadow-batch':'/internal/catalog/production-batch','POST',[],[],[],[
            'HTTP_AUTHORIZATION'=>$auth,'HTTP_IDEMPOTENCY_KEY'=>$id,'CONTENT_TYPE'=>'application/json'
        ],$body);
        $trace=$ctx->getValue('traceparent');
        if (is_array($trace)&&count($trace)===1) { $trace=reset($trace); }
        if (is_string($trace)&&strlen($trace)<=55) { $http->headers->set('traceparent',$trace); }
        $kernel=new Kernel($_SERVER['APP_ENV']??'dev',false);
        try {
            $response=$kernel->handle($http);
            $status=$response->getStatusCode();
            $kernel->terminate($http,$response);
            if ($status!==200) {
                $code=match($status) {
                    400=>StatusCode::INVALID_ARGUMENT,401=>StatusCode::UNAUTHENTICATED,403=>StatusCode::PERMISSION_DENIED,
                    409=>StatusCode::ALREADY_EXISTS,429=>StatusCode::RESOURCE_EXHAUSTED,
                    503=>StatusCode::UNAVAILABLE,default=>StatusCode::INTERNAL
                };
                throw new GRPCException('Catalog request rejected',$code);
            }
            $data=json_decode((string)$response->getContent(),true,64,JSON_THROW_ON_ERROR);
            return new ImportBatchResponse(['accepted'=>(int)$data['accepted'],'rejected'=>(int)$data['rejected']]);
        } finally { $kernel->shutdown(); }
    }
}
