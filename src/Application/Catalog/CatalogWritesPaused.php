<?php

declare(strict_types=1);

namespace App\Application\Catalog;

final class CatalogWritesPaused extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Legacy catalog writes are paused.');
    }
}
