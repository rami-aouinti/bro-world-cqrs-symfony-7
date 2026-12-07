<?php

declare(strict_types=1);

namespace Tests;

use App\Notification\Infrastructure\WorkerTelemetry;
use PHPUnit\Framework\TestCase;

final class WorkerTelemetryTest extends TestCase
{
    public function testFleetAggregationAndStaleness(): void
    {
        $lines = WorkerTelemetry::format([
            '{"state":"idle","at":990,"memory":100}',
            '{"state":"busy","at":999,"memory":200}',
            '{"state":"busy","at":800,"memory":999}',
            '{"state":"stopped","at":999,"memory":999}',
            '{"state":"private@example.test","at":999,"memory":999}',
            false,
        ],['handled'=>'12','errors'=>'2'],1000);
        $output = implode("\n",$lines);
        foreach (['idle','busy','stale','stopped'] as $state) {
            self::assertStringContainsString('notification_workers{state="'.$state.'"} 1',$output);
        }
        self::assertStringContainsString('notification_worker_memory_bytes 300',$output);
        self::assertStringContainsString('notification_worker_handled_total 12',$output);
        self::assertStringContainsString('notification_worker_errors_total 2',$output);
        self::assertStringNotContainsString('private@example.test',$output);
    }

    public function testEmptyFleetHasExplicitZeroStates(): void
    {
        $output = implode("\n",WorkerTelemetry::format([],[],1000));
        self::assertStringContainsString('notification_worker_metrics_available 1',$output);
        self::assertStringContainsString('notification_workers{state="idle"} 0',$output);
        self::assertStringContainsString('notification_worker_handled_total 0',$output);
    }
}
