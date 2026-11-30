<?php
declare(strict_types=1);
namespace App\Infrastructure\Grpc;
use AffiliateFlow\Rpc\Catalog\V1\ImportBatchRequest;
use AffiliateFlow\Rpc\Catalog\V1\ImportBatchResponse;
use Spiral\RoadRunner\GRPC\ContextInterface;
use Spiral\RoadRunner\GRPC\ServiceInterface;
interface CatalogImportInterface extends ServiceInterface
{
    public const NAME = 'affiliate.catalog.v1.CatalogImport';
    public function ImportBatch(ContextInterface $ctx,ImportBatchRequest $request): ImportBatchResponse;
}
