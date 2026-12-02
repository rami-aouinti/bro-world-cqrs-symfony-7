<?php
declare(strict_types=1);
namespace Tests\App\Commerce\Shipping\Messaging;
use App\Commerce\Shipping\Messaging\ShipmentStatusChangedHandler;
use App\Shared\Contract\Commerce\ShipmentStatusChanged;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
final class ShipmentStatusChangedHandlerTest extends TestCase
{
    public function testInvalidIntegrationEventIsRejectedBeforeDatabaseAccess():void {
        $db=$this->createMock(Connection::class);
        $db->expects($this->never())->method('transactional');
        $this->expectException(UnrecoverableMessageHandlingException::class);
        (new ShipmentStatusChangedHandler($db))(new ShipmentStatusChanged('invalid','8b3c5b7a-7b11-4e8d-9f35-1d3c7c4c0a10','preparing',null,null,'2026-12-02T01:00:00Z',null,null));
    }
}
