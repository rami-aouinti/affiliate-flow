<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Domain\Security;

final class ScopePolicy
{
    public static function allows(array $claims, string $role, array $scopes): bool
    {
        if (!is_array($claims['roles']??null) || !is_array($claims['scopes']??null) || !in_array($role,$claims['roles'],true)) {
            return false;
        }
        foreach ($scopes as $scope) {
            if (!is_string($scope) || !in_array($scope,$claims['scopes'],true)) { return false; }
        }
        return true;
    }
}
