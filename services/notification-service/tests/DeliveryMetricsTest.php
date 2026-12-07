<?php

declare(strict_types=1);

namespace Tests;

use App\Notification\Infrastructure\DeliveryMetrics;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class DeliveryMetricsTest extends TestCase
{
    public function testEmptyDatabaseExportsStableZeroSeries(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::exactly(3))->method('fetchAllAssociative')->willReturn([]);
        $output = (new DeliveryMetrics($db))->render();
        self::assertStringContainsString('notification_jobs{channel="email",status="queued"} 0', $output);
        self::assertStringContainsString('notification_expired_leases{channel="push"} 0', $output);
        self::assertStringContainsString('notification_failures_last_hour{event="failed",category="unknown"} 0', $output);
        self::assertStringContainsString('notification_processing_seconds_last_hour{event="sent"} 0.000000', $output);
        self::assertStringEndsWith("\n", $output);
    }

    public function testAggregatesDiagnosticsAndBoundsLabels(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::exactly(3))->method('fetchAllAssociative')->willReturnOnConsecutiveCalls(
            [
                ['channel'=>'email','status'=>'queued','total'=>8,'due'=>5,'expired'=>0,'age'=>42],
                ['channel'=>'push','status'=>'processing','total'=>3,'due'=>0,'expired'=>2,'age'=>0],
                ['channel'=>'private@example.test','status'=>'queued','total'=>1,'due'=>1,'expired'=>0,'age'=>1],
            ],
            [['event_type'=>'sent','total'=>12]],
            [
                ['event_type'=>'failed','failure_category'=>null,'total'=>2,'measured'=>1,'duration_sum'=>250],
                ['event_type'=>'failed','failure_category'=>'private@example.test','total'=>3,'measured'=>2,'duration_sum'=>750],
                ['event_type'=>'retry_scheduled','failure_category'=>'delivery_error','total'=>4,'measured'=>4,'duration_sum'=>2000],
            ]
        );
        $output = (new DeliveryMetrics($db))->render();
        self::assertStringContainsString('notification_due_jobs{channel="email"} 5', $output);
        self::assertStringContainsString('notification_oldest_due_seconds{channel="email"} 42', $output);
        self::assertStringContainsString('notification_expired_leases{channel="push"} 2', $output);
        self::assertStringContainsString('notification_events_total{event="sent"} 12', $output);
        self::assertStringContainsString('notification_failures_last_hour{event="failed",category="unknown"} 5', $output);
        self::assertStringContainsString('notification_processing_measured_last_hour{event="failed"} 3', $output);
        self::assertStringContainsString('notification_processing_seconds_last_hour{event="failed"} 1.000000', $output);
        self::assertStringNotContainsString('private@example.test', $output);
    }
}
