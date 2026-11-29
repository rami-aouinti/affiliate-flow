<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Persistence;

use Doctrine\DBAL\Connection;

final class Transaction
{
    public static function run(Connection $db, callable $work): mixed
    {
        return $db->transactional($work);
    }

    public static function requireActive(Connection $db): void
    {
        if (!$db->isTransactionActive()) { throw new \LogicException('An active transaction is required.'); }
    }
}
