<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Domain\Tenant;

use AffiliateFlow\Core\Domain\Identity\Uuid;

final readonly class TenantContext
{
    public function __construct(public string $tenantId, public string $subject)
    {
        if (!Uuid::valid($tenantId) || $subject==='') { throw new \InvalidArgumentException('Invalid tenant context.'); }
    }

    public function assertTenant(string $tenant): void
    {
        if ($this->tenantId!==$tenant) { throw new \DomainException('Tenant mismatch.'); }
    }
}
