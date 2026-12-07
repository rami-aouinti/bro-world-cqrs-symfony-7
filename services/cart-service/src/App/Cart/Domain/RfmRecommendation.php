<?php

declare(strict_types=1);

namespace App\Cart\Domain;

final class RfmRecommendation
{
    /**
     * Recommendations describe cohorts, not eligible email recipients.
     *
     * @return array{segment: string, customers: int, share_percent: float, action: string, requires_consent: bool, automatic_execution: bool}
     */
    public static function forSegment(RfmSegment $segment, int $customers, int $total): array
    {
        if ($customers < 0 || $total < 0 || $customers > $total) {
            throw new \InvalidArgumentException('Invalid cohort counters');
        }

        $action = match ($segment) {
            RfmSegment::Champions => 'vip_rewards',
            RfmSegment::Loyal => 'loyalty_and_cross_sell',
            RfmSegment::NewBuyer => 'welcome_journey',
            RfmSegment::Occasional => 'second_purchase',
            RfmSegment::AtRisk => 'reactivation',
            RfmSegment::Inactive => 'win_back',
        };

        return [
            'segment' => $segment->value,
            'customers' => $customers,
            'share_percent' => $total > 0 ? round(100 * $customers / $total, 2) : 0.0,
            'action' => $customers > 0 ? $action : 'collect_more_data',
            'requires_consent' => true,
            'automatic_execution' => false,
        ];
    }
}
