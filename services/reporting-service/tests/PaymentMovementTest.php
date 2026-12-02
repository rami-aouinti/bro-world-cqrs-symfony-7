<?php

declare(strict_types=1);

namespace Tests;

use App\Reporting\Domain\PaymentMovement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PaymentMovementTest extends TestCase
{
    private const PAYLOAD = [
        'event_id' => '1a78e313-1234-4567-8123-123456789abc',
        'order_id' => '1a78e313-1234-4567-8123-123456789abd',
        'cents' => 14999,
        'currency' => 'EUR',
        'status' => 'captured',
        'aggregate_version' => 2,
        'version' => 1,
        'occurred_at' => '2026-12-01T23:59:59Z',
    ];

    public function testReadsProducerPayload(): void
    {
        $capture = PaymentMovement::fromPayload(self::PAYLOAD);

        self::assertSame(14999, $capture->amountMinor);
        self::assertSame('EUR', $capture->currency);
        self::assertSame('2026-12-01T23:59:59+00:00', $capture->occurredAt->format(DATE_ATOM));
    }

    public function testRecognizesRefunds(): void
    {
        foreach (['partially_refunded', 'refunded'] as $status) {
            $movement = PaymentMovement::fromPayload(array_replace(self::PAYLOAD, ['status' => $status, 'cents' => 199]));
            self::assertTrue($movement->status->isRefund());
            self::assertSame(199, $movement->amountMinor);
        }
    }

    #[DataProvider('invalidFields')]
    public function testRejectsInvalidPayload(string $field, mixed $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        PaymentMovement::fromPayload(array_replace(self::PAYLOAD, [$field => $value]));
    }

    public static function invalidFields(): iterable
    {
        yield 'authorization' => ['status', 'authorized'];
        yield 'unknown version' => ['version', 2];
        yield 'invalid event id' => ['event_id', 'invalid'];
        yield 'negative amount' => ['cents', -1];
        yield 'decimal amount' => ['cents', 14.99];
        yield 'invalid date' => ['occurred_at', '2026-02-31T12:00:00Z'];
        yield 'null byte' => ['occurred_at', "2026-12-01T23:59:59Z\0"];
    }
}
