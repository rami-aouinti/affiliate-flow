<?php

declare(strict_types=1);

namespace App\Application\Catalog;

use Doctrine\DBAL\Connection;

final class CatalogWriteFence
{
    public static function assertWritable(Connection $db): void
    {
        if (!$db->isTransactionActive()) {
            throw new \LogicException('Catalog fence requires an active transaction.');
        }

        if ('legacy' !== $db->fetchOne('SELECT mode FROM catalog_write_control WHERE singleton = true FOR SHARE')) {
            throw new CatalogWritesPaused();
        }
    }
}
