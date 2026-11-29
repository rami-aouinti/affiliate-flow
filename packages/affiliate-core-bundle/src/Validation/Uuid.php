<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Validation;

use AffiliateFlow\Core\EventIdentifier;

final class Uuid
{
    public static function valid(mixed $value): bool { return EventIdentifier::valid($value); }
    public static function v4(): string
    {
        $b=random_bytes(16);
        $b[6]=chr((ord($b[6])&15)|64);
        $b[8]=chr((ord($b[8])&63)|128);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($b),4));
    }
}
