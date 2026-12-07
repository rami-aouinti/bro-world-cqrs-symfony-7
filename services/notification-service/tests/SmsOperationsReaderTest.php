<?php
declare(strict_types=1);

namespace Tests;

use App\Notification\Infrastructure\SmsOperationsReader;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class SmsOperationsReaderTest extends TestCase
{
    public function testPaginationAndBoundFilters(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchAllAssociative')
            ->with(self::stringContains('WHERE status=? AND provider=? ORDER BY created_at DESC,notification_id DESC,attempt DESC LIMIT 26 OFFSET 25'), ['accepted','twilio'])
            ->willReturn(array_fill(0,26,['status'=>'accepted']));
        $result = (new SmsOperationsReader($db))->attempts(2,'accepted','twilio');
        self::assertCount(25,$result['items']);
        self::assertTrue($result['has_more']);
    }

    public function testInvalidProviderRejectedBeforeDatabaseQuery(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::never())->method('fetchAllAssociative');
        $this->expectException(\InvalidArgumentException::class);
        (new SmsOperationsReader($db))->inbox(1,'pending','invalid');
    }

    public function testDetailOmitsProviderReferenceAndBoundsHistory(): void
    {
        $id = '12345678-1234-1234-1234-123456789abc';
        $db = $this->createMock(Connection::class);
        $db->method('transactional')->willReturnCallback(static fn ($callback) => $callback($db));
        $db->expects(self::once())->method('fetchAssociative')->with(self::stringContains('WHERE notification_id=? AND attempt=?'), [$id,1])->willReturn(['notification_id'=>$id,'attempt'=>'1','provider'=>'twilio','provider_reference'=>'SMprivate','status'=>'accepted','reserved_micros'=>'100']);
        $db->expects(self::exactly(2))->method('fetchAllAssociative')->willReturnOnConsecutiveCalls(array_fill(0,101,['status'=>'accepted']),[['status'=>'delivered']]);
        $result = (new SmsOperationsReader($db))->detail($id,1);
        self::assertNotNull($result);
        self::assertArrayNotHasKey('provider_reference',$result['attempt']);
        self::assertSame(1,$result['attempt']['attempt']);
        self::assertCount(100,$result['segments']);
        self::assertTrue($result['segments_truncated']);
        self::assertFalse($result['receipts_truncated']);
    }

    public function testMissingAttemptDoesNotQueryHistory(): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('transactional')->willReturnCallback(static fn ($callback) => $callback($db));
        $db->method('fetchAssociative')->willReturn(false);
        $db->expects(self::never())->method('fetchAllAssociative');
        self::assertNull((new SmsOperationsReader($db))->detail('12345678-1234-1234-1234-123456789abc',1));
    }
}
