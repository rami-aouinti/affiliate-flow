<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Logging;

final class JsonLogger implements \AffiliateFlow\Core\Application\Port\Logger
{
    public function log(string $level,string $event,array $context=[]): void
    {
        $safe=[];
        foreach (['request_id','trace_id','service','route','status','duration_ms','event_id'] as $key) {
            if (isset($context[$key])&&is_scalar($context[$key])) { $safe[$key]=$context[$key]; }
        }
        error_log(json_encode(['timestamp'=>gmdate(DATE_ATOM),'level'=>$level,'event'=>$event,'context'=>$safe],JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE));
    }
}
