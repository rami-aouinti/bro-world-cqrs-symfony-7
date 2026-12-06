<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Commerce\Application\OrderIntegrationOutboxRelay;
use App\Commerce\Shipping\Application\ShipmentOutboxRelay;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;

final class OrderOutboxSafetyTest extends TestCase
{
    private function connection(): Connection
    {
        $db=$this->createMock(Connection::class);
        $db->method('transactional')->willReturnCallback(static fn(callable $fn)=>$fn($db));
        return $db;
    }

    public function testIdleIntegrationOutboxNeverPublishes(): void
    {
        $db=$this->connection();
        $db->expects(self::once())->method('fetchAssociative')->willReturn(false);
        $db->expects(self::never())->method('executeStatement');
        $sender=$this->createMock(SenderInterface::class);
        $sender->expects(self::never())->method('send');
        self::assertFalse((new OrderIntegrationOutboxRelay($db,$sender))->publishOne());
    }

    public function testUnsupportedIntegrationEventRemainsPending(): void
    {
        $db=$this->connection();
        $db->expects(self::once())->method('fetchAssociative')->willReturn([
            'event_id'=>'event-1','event_type'=>'unsupported','payload'=>'{}',
        ]);
        $db->expects(self::once())->method('executeStatement')
            ->with(self::stringContains('AND published_at IS NULL'),['Unsupported integration event type','event-1'])
            ->willReturn(1);
        $sender=$this->createMock(SenderInterface::class);
        $sender->expects(self::never())->method('send');
        $this->expectException(\RuntimeException::class);
        (new OrderIntegrationOutboxRelay($db,$sender))->publishOne();
    }

    public function testIdleShipmentOutboxNeverPublishes(): void
    {
        $db=$this->connection();
        $db->expects(self::once())->method('fetchAssociative')->willReturn(false);
        $db->expects(self::never())->method('executeStatement');
        $sender=$this->createMock(SenderInterface::class);
        $sender->expects(self::never())->method('send');
        self::assertFalse((new ShipmentOutboxRelay($db,$sender))->publishOne());
    }

    public function testShipmentTransportFailureDoesNotMarkPublished(): void
    {
        $db=$this->connection();
        $db->expects(self::once())->method('fetchAssociative')->willReturn(['event_id'=>'00000000-0000-4000-8000-000000000001']);
        $db->expects(self::once())->method('executeStatement')
            ->with(self::stringContains('AND published_at IS NULL'),['Transport unavailable','00000000-0000-4000-8000-000000000001'])
            ->willReturn(1);
        $sender=$this->createMock(SenderInterface::class);
        $sender->expects(self::once())->method('send')->willThrowException(new \RuntimeException('Transport unavailable'));
        $this->expectException(\RuntimeException::class);
        (new ShipmentOutboxRelay($db,$sender))->publishOne();
    }
}
