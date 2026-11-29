<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Grpc;

final class MutualTlsClientFactory
{
    /** Pass PEM contents from a protected secret store, not filenames. */
    public function create(string $stubClass,string $target,string $ca,string $certificate,string $privateKey): object
    {
        if (!extension_loaded('grpc')||!class_exists($stubClass)||!is_subclass_of($stubClass,\Grpc\BaseStub::class)) {
            throw new \RuntimeException('Native gRPC and generated stubs required.');
        }
        if ($target===''||preg_match('/[\x00-\x20\x7f]/',$target)||$ca===''||$certificate===''||$privateKey==='') {
            throw new \InvalidArgumentException('Invalid mTLS configuration.');
        }
        $credentials=\Grpc\ChannelCredentials::createSsl($ca,$privateKey,$certificate);
        return new $stubClass($target,['credentials'=>$credentials]);
    }
}
