<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Payment\Messaging\PaymentEvent;
use App\Payment\Messaging\PaymentInboxHandler;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

final class PaymentInboxReplaySafetyTest extends TestCase
{
    private function payload(): array
    {
        return [
            'event_id'=>'00000000-0000-4000-8000-000000000001',
            'order_id'=>'00000000-0000-4000-8000-000000000002',
            'cents'=>1500,'currency'=>'EUR','status'=>'captured',
            'version'=>1,'aggregate_version'=>2,'occurred_at'=>'2026-01-01T10:00:00Z',
        ];
    }

    private function connection(): Connection
    {
        $db=$this->createMock(Connection::class);
        $db->method('transactional')->willReturnCallback(static fn(callable $fn)=>$fn($db));
        return $db;
    }

    public function testIdenticalReplayIsAccepted(): void
    {
        $p=$this->payload();
        $db=$this->connection();
        $db->expects(self::exactly(2))->method('executeStatement')
            ->with(self::stringContains('ON DUPLICATE KEY UPDATE event_id=event_id'),
                [$p['event_id'],$p['order_id'],$p['aggregate_version'],json_encode($p,JSON_THROW_ON_ERROR)])
            ->willReturnOnConsecutiveCalls(1,0);
        $db->expects(self::exactly(2))->method('fetchOne')
            ->with(self::stringContains('WHERE event_id=?'),[$p['event_id']])
            ->willReturn(json_encode($p,JSON_THROW_ON_ERROR));
        $handler=new PaymentInboxHandler($db);
        $handler(new PaymentEvent($p));
        $handler(new PaymentEvent($p));
    }

    public function testConflictingReplayIsRejected(): void
    {
        $p=$this->payload();
        $stored=$p;
        $stored['cents']=2000;
        $db=$this->connection();
        $db->expects(self::once())->method('executeStatement')->willReturn(0);
        $db->expects(self::once())->method('fetchOne')->willReturn(json_encode($stored,JSON_THROW_ON_ERROR));
        $this->expectException(UnrecoverableMessageHandlingException::class);
        (new PaymentInboxHandler($db))(new PaymentEvent($p));
    }

    public function testInvalidEventNeverStartsTransaction(): void
    {
        $p=$this->payload();
        $p['cents']=-1;
        $db=$this->createMock(Connection::class);
        $db->expects(self::never())->method('transactional');
        $this->expectException(UnrecoverableMessageHandlingException::class);
        (new PaymentInboxHandler($db))(new PaymentEvent($p));
    }
}
