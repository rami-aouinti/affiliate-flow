<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Grpc;

use AffiliateFlow\Core\Observability\TraceContext;

final class CallMetadata
{
    public static function build(string $token,TraceContext $trace): array
    {
        if ($token===''||preg_match('/[\x00-\x20\x7f]/',$token)) { throw new \InvalidArgumentException('Invalid bearer token.'); }
        return ['authorization'=>['Bearer '.$token],'traceparent'=>[$trace->header()]];
    }

    public static function options(int $deadlineMs): array
    {
        if ($deadlineMs<1||$deadlineMs>60000) { throw new \InvalidArgumentException('Invalid RPC deadline.'); }
        return ['timeout'=>$deadlineMs*1000];
    }
}
