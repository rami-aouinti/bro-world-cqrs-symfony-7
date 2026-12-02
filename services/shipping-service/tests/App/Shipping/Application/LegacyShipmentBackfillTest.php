<?php
declare(strict_types=1);

namespace Tests\App\Shipping\Application;

use App\Shipping\Application\LegacyShipmentBackfill;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class LegacyShipmentBackfillTest extends TestCase
{
    private const SHIPMENT = [
        'order_id'=>'8b3c5b7a-7b11-4e8d-9f35-1d3c7c4c0a10',
        'status'=>'shipped', 'carrier'=>'DHL', 'tracking_number'=>'ABC123',
        'created_at'=>'2026-12-01 01:00:00', 'shipped_at'=>'2026-12-01 03:00:00.010000',
        'shipping'=>['name'=>'QA','address'=>'Test 1','city'=>'Köln','postalCode'=>'50000','country'=>'DE'],
    ];

    public function testDryRunFlagsDivergenceWithoutWriting(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects($this->never())->method('insert');
        $db->expects($this->never())->method('executeStatement');
        $db->expects($this->once())->method('fetchAssociative')
            ->willReturn(['status'=>'preparing','carrier'=>null,'tracking_number'=>null]);

        self::assertSame('conflict', (new LegacyShipmentBackfill($db))->import(self::SHIPMENT, true));
    }

    public function testImportStoresShipmentAndAuditTogether(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects($this->once())->method('transactional')
            ->willReturnCallback(static fn (callable $operation) => $operation());
        $db->expects($this->exactly(2))->method('insert')->willReturnCallback(static function (string $table, array $row): int {
            if ($table === 'shipments') {
                self::assertSame('shipped', $row['status']);
                self::assertSame('2026-12-01 03:00:00.010000', $row['shipped_at']);
                self::assertSame(self::SHIPMENT['shipping'], json_decode($row['shipping_address'], true, flags: JSON_THROW_ON_ERROR));
            } else {
                self::assertSame('shipment_events', $table);
                self::assertSame('shipment.legacy_imported', $row['event_type']);
                self::assertSame('applied', $row['processing_status']);
            }

            return 1;
        });
        $db->expects($this->once())->method('executeStatement')->willReturn(1);

        self::assertSame('imported', (new LegacyShipmentBackfill($db))->import(self::SHIPMENT, false));
    }
}
