<?php
declare(strict_types=1);
namespace App\Infrastructure\Grpc;
use AffiliateFlow\Core\Application\Port\TokenProvider;
use AffiliateFlow\Core\Grpc\CallMetadata;
use AffiliateFlow\Core\Domain\Observability\TraceContext;
use AffiliateFlow\Rpc\Catalog\V1\ImportBatchRequest;

final readonly class CatalogGrpcTransport
{
    public function __construct(private TokenProvider $tokens,private string $target,private string $insecureLocal) {}
    public function import(string $id,string $merchant,array $rows): array
    {
        if (!extension_loaded('grpc')) { throw new \RuntimeException('gRPC transport not installed.'); }
        if ($this->insecureLocal==='1' && $this->target==='catalog-grpc:9001') {
            $credentials=\Grpc\ChannelCredentials::createInsecure();
        } else { $credentials=\Grpc\ChannelCredentials::createSsl(); }
        $stub=new CatalogImportStub($this->target,['credentials'=>$credentials]);
        try {
            $message=new ImportBatchRequest(['job_id'=>$id,'merchant_id'=>$merchant,'rows_json'=>json_encode($rows,JSON_THROW_ON_ERROR)]);
            $trace=TraceContext::fromHeader(null);
            $span=\OpenTelemetry\API\Trace\Span::getCurrent()->getContext();
            if ($span->isValid()) { $trace=TraceContext::fromHeader('00-'.$span->getTraceId().'-'.$span->getSpanId().'-'.sprintf('%02x',$span->getTraceFlags())); }
            for ($attempt=0;$attempt<2;++$attempt) {
                [$reply,$status]=$stub->importBatch($message,CallMetadata::build($this->tokens->token(),$trace),CallMetadata::options(30000))->wait();
                if ($status->code===\Grpc\STATUS_UNAUTHENTICATED && $attempt===0) { $this->tokens->invalidate(); continue; }
                if ($status->code!==\Grpc\STATUS_OK||$reply===null) { throw new \RuntimeException('Catalog RPC rejected or unavailable: '.(int)$status->code); }
                $accepted=$reply->getAccepted();$rejected=$reply->getRejected();
                if ($accepted+$rejected!==count($rows)) { throw new \RuntimeException('Invalid Catalog RPC response.'); }
                return ['accepted'=>$accepted,'rejected'=>$rejected];
            }
            throw new \RuntimeException('Catalog RPC authentication failed.');
        } finally { $stub->close(); }
    }
}
