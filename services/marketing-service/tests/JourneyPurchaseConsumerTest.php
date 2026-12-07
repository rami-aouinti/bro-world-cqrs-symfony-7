<?php

declare(strict_types=1);

namespace Tests;

use App\Marketing\Domain\JourneyPurchase;
use App\Marketing\Infrastructure\JourneyPurchaseConsumer;
use App\Shared\Contract\Commerce\CustomerPurchaseRecorded;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

final class JourneyPurchaseConsumerTest extends TestCase
{
    private function event(int $amount = 2500, string $paid = '2026-12-07T15:00:00Z'): CustomerPurchaseRecorded
    {
        return new CustomerPurchaseRecorded(
            '12345678-1234-4234-8234-123456789abc',
            str_repeat('a', 64), 'EUR', $amount, '2026-12-07T14:00:00Z', $paid, []
        );
    }

    public function testEquivalentUtcDatesHaveSameFingerprint(): void
    {
        $first = JourneyPurchase::fromEvent($this->event());
        $second = JourneyPurchase::fromEvent($this->event(2500, '2026-12-07T16:00:00+01:00'));
        self::assertSame($first->fingerprint, $second->fingerprint);
        self::assertSame('2026-12-07 15:00:00.000000', $first->paidAt);
        self::assertNotSame($first->fingerprint, JourneyPurchase::fromEvent($this->event(2600))->fingerprint);
    }

    public function testDuplicateDeliveryUsesSameInboxKey(): void
    {
        $event = $this->event();
        $purchase = JourneyPurchase::fromEvent($event);
        $db = $this->createMock(Connection::class);
        $db->expects(self::exactly(2))->method('transactional')
            ->willReturnCallback(static fn (callable $work) => $work($db));
        $db->expects(self::exactly(2))->method('executeStatement')
            ->with(self::stringContains('ON DUPLICATE KEY UPDATE'), [$purchase->orderId, $purchase->fingerprint, $purchase->paidAt])
            ->willReturn(1);
        $db->expects(self::exactly(2))->method('fetchOne')->willReturn($purchase->fingerprint);
        $consumer = new JourneyPurchaseConsumer($db);
        $consumer($event);
        $consumer($event);
    }

    public function testConflictingFingerprintIsUnrecoverable(): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('transactional')->willReturnCallback(static fn (callable $work) => $work($db));
        $db->method('executeStatement')->willReturn(0);
        $db->method('fetchOne')->willReturn(str_repeat('b', 64));
        $this->expectException(UnrecoverableMessageHandlingException::class);
        (new JourneyPurchaseConsumer($db))($this->event());
    }

    public function testInvalidEventNeverTouchesDatabase(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::never())->method('transactional');
        $this->expectException(UnrecoverableMessageHandlingException::class);
        (new JourneyPurchaseConsumer($db))($this->event(-1));
    }
}
