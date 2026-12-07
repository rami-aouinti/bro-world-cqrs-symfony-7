<?php

declare(strict_types=1);

namespace Tests;

use App\Notification\Infrastructure\DeliveryMonitoring;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class DeliveryMonitoringTest extends TestCase
{
    private const ID = '12345678-1234-4234-8234-123456789abc';

    public function testOverviewAggregatesChannelsWithoutInventingSuccessRate(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchAllAssociative')->willReturn([
            ['channel'=>'email','status'=>'sent','total'=>'8','due'=>'0','expired'=>'0'],
            ['channel'=>'email','status'=>'failed','total'=>'2','due'=>'0','expired'=>'0'],
            ['channel'=>'email','status'=>'queued','total'=>'5','due'=>'3','expired'=>'0'],
            ['channel'=>'email','status'=>'processing','total'=>'2','due'=>'0','expired'=>'1'],
        ]);
        $result = (new DeliveryMonitoring($db))->overview();
        self::assertSame(80.0, $result['channels'][0]['success_percent']);
        self::assertSame(3, $result['channels'][0]['due']);
        self::assertSame(1, $result['channels'][0]['expired_leases']);
        self::assertNull($result['channels'][1]['success_percent']);
        self::assertTrue($result['sent_means_transport_accepted']);
    }

    public function testTimelineReturnsEventsInChronologicalSequence(): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('transactional')->willReturnCallback(static fn ($callback) => $callback($db));
        $db->method('fetchAssociative')->willReturn(['id'=>self::ID,'attempts'=>'2','status'=>'sent']);
        $db->method('fetchAllAssociative')->willReturn([
            ['event_type'=>'sent','occurred_at'=>'2026-12-07 10:00:02'],
            ['event_type'=>'queued','occurred_at'=>'2026-12-07 10:00:00'],
        ]);
        $result = (new DeliveryMonitoring($db))->timeline(self::ID);
        self::assertSame(2, $result['job']['attempts']);
        self::assertSame(['queued','sent'], array_column($result['events'], 'event_type'));
    }

    public function testMissingJobReturnsNullWithoutReadingHistory(): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('transactional')->willReturnCallback(static fn ($callback) => $callback($db));
        $db->method('fetchAssociative')->willReturn(false);
        $db->expects(self::never())->method('fetchAllAssociative');
        self::assertNull((new DeliveryMonitoring($db))->timeline(self::ID));
    }

    public function testInvalidIdIsRejectedBeforeDatabaseAccess(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::never())->method('transactional');
        $this->expectException(\InvalidArgumentException::class);
        (new DeliveryMonitoring($db))->timeline('invalid');
    }

    public function testAnalyticsCombinesUnknownCategoriesAndMeasuredDurations(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchAllAssociative')->willReturn([
            ['event_type'=>'sent','category'=>'unknown','total'=>4,'measured'=>2,'duration_sum'=>300],
            ['event_type'=>'failed','category'=>'unknown','total'=>2,'measured'=>0,'duration_sum'=>null],
            ['event_type'=>'failed','category'=>'legacy','total'=>1,'measured'=>1,'duration_sum'=>600],
            ['event_type'=>'retry_scheduled','category'=>'delivery_error','total'=>3,'measured'=>0,'duration_sum'=>null],
        ]);
        $result = (new DeliveryMonitoring($db))->analytics(24);
        self::assertSame(['sent'=>4,'failed'=>3,'retry_scheduled'=>3], $result['events']);
        self::assertSame(3, $result['measured_attempts']);
        self::assertSame(300.0, $result['average_processing_ms']);
        self::assertSame(['category'=>'unknown','retries'=>0,'terminal_failures'=>3], $result['categories'][1]);
    }

    public function testEmptyAnalyticsDoesNotInventLatency(): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('fetchAllAssociative')->willReturn([]);
        $result = (new DeliveryMonitoring($db))->analytics(168);
        self::assertNull($result['average_processing_ms']);
        self::assertSame(0, $result['measured_attempts']);
    }

    public function testInvalidAnalyticsPeriodIsRejectedBeforeDatabaseAccess(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::never())->method('fetchAllAssociative');
        $this->expectException(\InvalidArgumentException::class);
        (new DeliveryMonitoring($db))->analytics(25);
    }
}
