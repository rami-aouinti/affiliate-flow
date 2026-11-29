<?php

declare(strict_types=1);

namespace AffiliateFlow\Core;

final class EventIdentifier
{
    public static function valid(mixed $value): bool
    {
        return is_string($value) && 1 === preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD', $value);
    }
}
