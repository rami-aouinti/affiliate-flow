<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Application\Security;

use AffiliateFlow\Core\Application\Port\TokenVerifier;
use AffiliateFlow\Core\Domain\Security\ScopePolicy;

final readonly class AccessPolicy
{
    public function __construct(private TokenVerifier $verifier) {}
    public function authorize(string $token,string $role,array $scopes): ?array
    {
        $claims=$this->verifier->verify($token);
        return $claims!==null&&ScopePolicy::allows($claims,$role,$scopes)?$claims:null;
    }
}
