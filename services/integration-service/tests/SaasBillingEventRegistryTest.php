<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\BillingEventRegistry;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class SaasBillingEventRegistryTest extends TestCase
{
    public function testMalformedEventIsRejectedBeforeDatabaseWork(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::never())->method('transactional');
        $this->expectException(\InvalidArgumentException::class);
        (new BillingEventRegistry($db))->processOnce('stripe', false, 'invalid', 'invoice.paid', static function (): void {});
    }

    public function testOuterTransactionIsRejected(): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('isTransactionActive')->willReturn(true);
        $db->expects(self::never())->method('transactional');
        $this->expectException(\LogicException::class);
        (new BillingEventRegistry($db))->processOnce('stripe', false, 'evt_test123', 'invoice.paid', static function (): void {});
    }

    public function testNewEventIsRecordedAndMarkedProcessed(): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('isTransactionActive')->willReturn(false);
        $db->method('transactional')->willReturnCallback(static fn (callable $fn) => $fn($db));
        $db->expects(self::once())->method('insert')->with('saas_billing_events', self::callback(
            static fn (array $row): bool => $row['event_id'] === 'evt_test123' && $row['live_mode'] === 0
        ));
        $db->expects(self::once())->method('update')->with('saas_billing_events', self::arrayHasKey('processed_at'), [
            'provider'=>'stripe', 'live_mode'=>0, 'event_id'=>'evt_test123',
        ]);
        $calls = 0;
        self::assertTrue((new BillingEventRegistry($db))->processOnce('stripe', false, 'evt_test123', 'invoice.paid', static function () use (&$calls): void { ++$calls; }));
        self::assertSame(1, $calls);
    }
}
