<?php

declare(strict_types=1);

namespace App\Marketing\Domain;

final class CampaignIntelligence
{
    private const MIN_IMPRESSIONS = 100;

    /** @return array{ctr_percent: ?float, previous_ctr_percent: ?float, change_percentage_points: ?float, recommendation: string} */
    public static function analyse(int $impressions, int $clicks, int $previousImpressions, int $previousClicks): array
    {
        if (min($impressions, $clicks, $previousImpressions, $previousClicks) < 0) {
            throw new \InvalidArgumentException('Campaign counters cannot be negative');
        }

        $ctr = $impressions > 0 ? round(100 * $clicks / $impressions, 2) : null;
        $previousCtr = $previousImpressions > 0 ? round(100 * $previousClicks / $previousImpressions, 2) : null;
        $change = $ctr !== null && $previousCtr !== null ? round($ctr - $previousCtr, 2) : null;

        $recommendation = match (true) {
            $clicks > $impressions || $previousClicks > $previousImpressions => 'review_tracking_quality',
            $impressions < self::MIN_IMPRESSIONS => 'collect_more_data',
            $clicks === 0 => 'review_creative_and_call_to_action',
            $previousImpressions < self::MIN_IMPRESSIONS => 'establish_baseline',
            $change !== null && $change <= -1.0 => 'review_declining_engagement',
            $change !== null && $change >= 1.0 => 'evaluate_improving_engagement',
            default => 'monitor_engagement',
        };

        return [
            'ctr_percent' => $ctr,
            'previous_ctr_percent' => $previousCtr,
            'change_percentage_points' => $change,
            'recommendation' => $recommendation,
        ];
    }
}
