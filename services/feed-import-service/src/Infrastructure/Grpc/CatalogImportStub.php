<?php
declare(strict_types=1);
namespace App\Infrastructure\Grpc;
use AffiliateFlow\Rpc\Catalog\V1\ImportBatchRequest;
use AffiliateFlow\Rpc\Catalog\V1\ImportBatchResponse;
final class CatalogImportStub extends \Grpc\BaseStub
{
    public function importBatch(ImportBatchRequest $request,array $metadata,array $options): \Grpc\UnaryCall
    {
        return $this->_simpleRequest('/affiliate.catalog.v1.CatalogImport/ImportBatch',$request,[ImportBatchResponse::class,'decode'],$metadata,$options);
    }
}
