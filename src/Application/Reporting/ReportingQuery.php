<?php

declare(strict_types=1);

namespace App\Application\Reporting;

use Doctrine\DBAL\Connection;

final class ReportingQuery
{
    public function __construct(private readonly Connection $db)
    {
    }

    /** @return list<array<string, mixed>> */
    public function daily(string $role, string $id): array
    {
        $owner = match ($role) {
            'publisher' => 'publisher_id',
            'merchant' => 'merchant_id',
            default => throw new \InvalidArgumentException('Invalid reporting role.'),
        };
        $money = 'publisher' === $role ? 'publisher_minor' : 'charge_minor';

        return $this->db->fetchAllAssociative(
            'SELECT day, currency, sum(recorded) AS recorded, sum(validated) AS validated,
             sum(rejected) AS rejected, sum(settled) AS settled, sum(unfunded) AS unfunded,
             sum('.$money.') AS amount_minor FROM reporting_daily WHERE '.$owner.' = ?
             GROUP BY day, currency ORDER BY day DESC LIMIT 90',
            [$id],
        );
    }
}
