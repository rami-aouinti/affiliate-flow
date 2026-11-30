<?php

declare(strict_types=1);

namespace App\Infrastructure\Import;

use AffiliateFlow\Core\Infrastructure\Security\ServiceTokenProvider as CoreTokenProvider;
use AffiliateFlow\Core\Application\Port\TokenProvider;

final class ServiceTokenProvider implements TokenProvider
{
    private readonly CoreTokenProvider $provider;
    public function __construct(string $url,string $secret)
    {
        $this->provider=new CoreTokenProvider($url,$secret,'affiliate-feed-service','catalog:import');
    }
    public function token(): string { return $this->provider->token(); }
    public function invalidate(): void { $this->provider->invalidate(); }
}
