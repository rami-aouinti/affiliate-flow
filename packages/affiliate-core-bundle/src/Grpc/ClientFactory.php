<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Grpc;

final class ClientFactory
{
    public function create(string $stubClass,string $target,?string $rootCertificates=null,bool $allowInsecureLocal=false): object
    {
        if (!extension_loaded('grpc') || !class_exists($stubClass) || !is_subclass_of($stubClass,\Grpc\BaseStub::class)) {
            throw new \RuntimeException('Install native gRPC and generated client stubs.');
        }
        if ($target===''||preg_match('/[\x00-\x20\x7f]/',$target)) { throw new \InvalidArgumentException('Invalid gRPC target.'); }
        if ($allowInsecureLocal && !preg_match('/^(localhost|127\.0\.0\.1):[0-9]+$/D',$target)) { throw new \InvalidArgumentException('Insecure RPC is local only.'); }
        $credentials=$allowInsecureLocal?\Grpc\ChannelCredentials::createInsecure():\Grpc\ChannelCredentials::createSsl($rootCertificates);
        return new $stubClass($target,['credentials'=>$credentials]);
    }
}
