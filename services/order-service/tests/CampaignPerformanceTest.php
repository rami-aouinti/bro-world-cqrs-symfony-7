<?php

declare(strict_types=1);

namespace Tests;

use App\Commerce\CampaignAnalytics;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class CampaignPerformanceTest extends TestCase
{
    private const ID = '12345678-1234-4234-8234-123456789abc';

    public function testZeroDenominatorsAreUndefined(): void
    {
        $metrics = CampaignAnalytics::performanceMetrics(0, 0, 0);
        self::assertNull($metrics['average_order_minor']);
        self::assertNull($metrics['revenue_to_discount_ratio']);
    }

    public function testCommercialRatiosAreNotReturnOnAdSpend(): void
    {
        $metrics = CampaignAnalytics::performanceMetrics(3, 10000, 2000);
        self::assertSame(3333, $metrics['average_order_minor']);
        self::assertSame(5.0, $metrics['revenue_to_discount_ratio']);
    }

    public function testInvalidPeriodDoesNotQueryDatabase(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::never())->method('fetchAllAssociative');
        $this->expectException(\InvalidArgumentException::class);
        (new CampaignAnalytics($db))->performance(self::ID, 15);
    }

    public function testCurrenciesAndPeriodsRemainSeparate(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchAllAssociative')
            ->with(self::stringContains('MIN(created_at)'), self::callback(static fn (array $params): bool => count($params) === 4 && $params[1] === self::ID))
            ->willReturn([
                ['currency' => 'EUR', 'period' => 'current', 'paid_orders' => '2', 'paid_revenue_minor' => '6000', 'paid_discount_minor' => '1000'],
                ['currency' => 'USD', 'period' => 'previous', 'paid_orders' => '1', 'paid_revenue_minor' => '4500', 'paid_discount_minor' => '500'],
            ]);
        $result = (new CampaignAnalytics($db))->performance(self::ID, 30);
        self::assertSame('EUR', $result['items'][0]['currency']);
        self::assertSame(6000, $result['items'][0]['current']['paid_revenue_minor']);
        self::assertSame(0, $result['items'][0]['previous']['paid_orders']);
        self::assertSame('USD', $result['items'][1]['currency']);
        self::assertSame(4500, $result['items'][1]['previous']['paid_revenue_minor']);
        self::assertFalse($result['refund_adjusted']);
        self::assertFalse($result['causal_attribution']);
    }
}
