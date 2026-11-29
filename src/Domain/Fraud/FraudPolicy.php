<?php

declare(strict_types=1);

namespace App\Domain\Fraud;

final class FraudPolicy
{
    /** @return array{score: int, accepted: bool, rules: list<string>} */
    public function assess(int $recent, int $minute, int $repeatLimit = 1, int $minuteLimit = 10, int $repeatWeight = 60, int $minuteWeight = 60, int $threshold = 60): array
    {
        $score = 0;
        $rules = [];
        if ($recent >= $repeatLimit) {
            $score += $repeatWeight;
            $rules[] = 'rapid_repeat';
        }

        if ($minute >= $minuteLimit) {
            $score += $minuteWeight;
            $rules[] = 'link_velocity';
        }

        return ['score' => min(100, $score), 'accepted' => $score < $threshold, 'rules' => $rules];
    }
}
