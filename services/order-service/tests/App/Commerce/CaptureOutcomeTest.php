<?php
declare(strict_types=1);

namespace Tests\App\Commerce;

use App\Commerce\CaptureOutcome;
use PHPUnit\Framework\TestCase;

final class CaptureOutcomeTest extends TestCase
{
    public function testUnknownAndRefundedPaymentsNeverTriggerCompensation(): void
    {
        foreach (['authorized', 'refunded', 'partially_refunded', 'unexpected'] as $status) {
            self::assertSame(CaptureOutcome::Unknown, CaptureOutcome::classify(
                ['status'=>$status, 'currency'=>'EUR', 'cents'=>100, 'captured_cents'=>0], 100, 'EUR',
            ));
        }
        self::assertSame(CaptureOutcome::Unknown, CaptureOutcome::classify(
            ['status'=>'cancelled', 'currency'=>'USD', 'cents'=>100, 'captured_cents'=>0], 100, 'EUR',
        ));
        self::assertSame(CaptureOutcome::Unknown, CaptureOutcome::classify(
            ['status'=>'cancelled', 'currency'=>'EUR', 'cents'=>100], 100, 'EUR',
        ));
    }

    public function testAuthoritativeCaptureAndTerminalUncapturedPayment(): void
    {
        $payment = ['currency'=>'EUR', 'cents'=>'100'];
        self::assertSame(CaptureOutcome::Captured, CaptureOutcome::classify(
            $payment + ['status'=>'captured', 'captured_cents'=>'100'], 100, 'EUR',
        ));
        foreach (['cancelled', 'declined'] as $status) {
            self::assertSame(CaptureOutcome::TerminalUncaptured, CaptureOutcome::classify(
                $payment + ['status'=>$status, 'captured_cents'=>'0'], 100, 'EUR',
            ));
        }
    }
}
