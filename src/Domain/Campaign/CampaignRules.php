<?php

declare(strict_types=1);

namespace App\Domain\Campaign;

final class CampaignRules
{
    public static function validateRates(int $cpc, int $publisher): void
    {
        if ($cpc <= 0 || $publisher < 0 || $publisher > $cpc) {
            throw new \InvalidArgumentException('Invalid CPC or publisher share.');
        }
    }

    public static function canTransition(string $from, string $to, int $balance, int $cpc): bool
    {
        return match ($from) {
            'draft', 'paused' => ('active' === $to && $balance >= $cpc) || 'closed' === $to,
            'active' => in_array($to, ['paused', 'closed'], true),
            default => false,
        };
    }
}
