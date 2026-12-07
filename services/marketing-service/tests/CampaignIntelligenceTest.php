<?php

declare(strict_types=1);

namespace Tests;

use App\Marketing\Domain\CampaignIntelligence;
use PHPUnit\Framework\TestCase;

final class CampaignIntelligenceTest extends TestCase
{
    public function testNoImpressionsDoesNotInventCtr(): void
    {
        $result = CampaignIntelligence::analyse(0, 0, 0, 0);
        self::assertNull($result['ctr_percent']);
        self::assertNull($result['change_percentage_points']);
        self::assertSame('collect_more_data', $result['recommendation']);
    }

    public function testDecliningEngagementUsesPercentagePoints(): void
    {
        $result = CampaignIntelligence::analyse(1000, 20, 1000, 40);
        self::assertSame(2.0, $result['ctr_percent']);
        self::assertSame(-2.0, $result['change_percentage_points']);
        self::assertSame('review_declining_engagement', $result['recommendation']);
    }

    public function testImprovingEngagement(): void
    {
        self::assertSame('evaluate_improving_engagement', CampaignIntelligence::analyse(1000, 40, 1000, 20)['recommendation']);
    }

    public function testLowSampleDoesNotTriggerPerformanceAdvice(): void
    {
        self::assertSame('collect_more_data', CampaignIntelligence::analyse(10, 0, 1000, 50)['recommendation']);
    }

    public function testSuspiciousCountersAreFlaggedNotClamped(): void
    {
        $result = CampaignIntelligence::analyse(100, 120, 100, 10);
        self::assertSame(120.0, $result['ctr_percent']);
        self::assertSame('review_tracking_quality', $result['recommendation']);
    }

    public function testMissingBaseline(): void
    {
        self::assertSame('establish_baseline', CampaignIntelligence::analyse(1000, 20, 0, 0)['recommendation']);
    }

    public function testNegativeCountersAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        CampaignIntelligence::analyse(-1, 0, 0, 0);
    }
}
