<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Testing;

use AffiliateFlow\Core\Validation\Uuid;

final class Fixtures
{
    public static function tenant(): array
    {
        return ['tenantId'=>Uuid::v4(),'subject'=>'test-'.Uuid::v4()];
    }
}
