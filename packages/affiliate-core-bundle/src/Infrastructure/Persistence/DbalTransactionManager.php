<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Persistence;

use AffiliateFlow\Core\Application\Port\TransactionManager;
use Doctrine\DBAL\Connection;
final readonly class DbalTransactionManager implements TransactionManager
{
    public function __construct(private Connection $db) {}
    public function run(callable $work): mixed { return $this->db->transactional(fn()=> $work()); }
}
