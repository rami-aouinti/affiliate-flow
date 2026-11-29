<?php

declare(strict_types=1);

namespace App\Domain\Fraud;

final class ShadowRiskModel
{
    /** @return array{score:int,rules:list<string>} */
    public function assess(int $recent, int $minute, int $publisherMinute, int $distinctLinks): array
    {
        $score = 0;
        $rules = [];
        if ($recent >= 1) {
            $score += 30;
            $rules[] = 'rapid_repeat';
        }

        if ($minute >= 10) {
            $score += 35;
            $rules[] = 'link_velocity';
        }

        if ($publisherMinute >= 50) {
            $score += 30;
            $rules[] = 'publisher_burst';
        }

        if ($publisherMinute >= 20 && $distinctLinks <= 2) {
            $score += 25;
            $rules[] = 'link_concentration';
        }

        return ['score' => min(100, $score), 'rules' => $rules];
    }
}
