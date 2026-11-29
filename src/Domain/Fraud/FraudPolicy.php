<?php

declare(strict_types=1);

namespace App\Domain\Fraud;

final class FraudPolicy
{
    /** @return array{score: int, accepted: bool, rules: list<string>} */
    public function assess(int $recent, int $minute): array
    {
        $score = 0;
        $rules = [];
        if ($recent >= 1) {
            $score += 60;
            $rules[] = 'rapid_repeat';
        }

        if ($minute >= 10) {
            $score += 60;
            $rules[] = 'link_velocity';
        }

        return ['score' => min(100, $score), 'accepted' => $score < 60, 'rules' => $rules];
    }
}
