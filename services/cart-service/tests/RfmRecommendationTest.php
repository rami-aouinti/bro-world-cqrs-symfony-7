<?php

declare(strict_types=1);

namespace Tests;

use App\Cart\Domain\RfmRecommendation;
use App\Cart\Domain\RfmSegment;
use PHPUnit\Framework\TestCase;

final class RfmRecommendationTest extends TestCase
{
    public function testActionsRemainAdvisoryAndConsentBound(): void
    {
        $actions = ['vip_rewards', 'loyalty_and_cross_sell', 'welcome_journey', 'reactivation', 'win_back', 'second_purchase'];
        foreach (RfmSegment::cases() as $index => $segment) {
            $result = RfmRecommendation::forSegment($segment, 10, 40);
            self::assertSame($actions[$index], $result['action']);
            self::assertSame(25.0, $result['share_percent']);
            self::assertTrue($result['requires_consent']);
            self::assertFalse($result['automatic_execution']);
        }
    }

    public function testEmptyCohortDoesNotRecommendSending(): void
    {
        $result = RfmRecommendation::forSegment(RfmSegment::Inactive, 0, 0);
        self::assertSame('collect_more_data', $result['action']);
        self::assertSame(0.0, $result['share_percent']);
    }

    public function testInvalidTotalsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        RfmRecommendation::forSegment(RfmSegment::Loyal, 11, 10);
    }
}
