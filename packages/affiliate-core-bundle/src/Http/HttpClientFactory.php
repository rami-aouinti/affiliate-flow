<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Http;

use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class HttpClientFactory
{
    public function create(float $timeout=5.0,float $maxDuration=15.0): HttpClientInterface
    {
        if ($timeout<=0 || $maxDuration<$timeout) { throw new \InvalidArgumentException('Invalid timeouts.'); }
        return HttpClient::create(['timeout'=>$timeout,'max_duration'=>$maxDuration,'max_redirects'=>0,'verify_peer'=>true,'verify_host'=>true]);
    }
}
