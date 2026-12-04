<?php
declare(strict_types=1);
namespace Tests;
use App\Shared\Infrastructure\Enterprise\TransactionalInbox;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class TransactionalInboxTest extends TestCase
{
    public function testEffectRunsInsideTransaction(): void
    {
        $db=$this->createMock(Connection::class);
        $inside=false;
        $db->expects(self::once())->method('transactional')->willReturnCallback(function ($callback) use (&$inside) {
            $inside=true;
            try { return $callback($this); } finally { $inside=false; }
        });
        $db->expects(self::once())->method('insert')->willReturn(1);
        $calls=0;
        (new TransactionalInbox($db))->process('event','fingerprint',function () use (&$calls,&$inside): void {
            self::assertTrue($inside);
            ++$calls;
        });
        self::assertSame(1,$calls);
    }
}
