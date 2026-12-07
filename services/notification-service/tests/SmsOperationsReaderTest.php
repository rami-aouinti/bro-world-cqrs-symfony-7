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
}
