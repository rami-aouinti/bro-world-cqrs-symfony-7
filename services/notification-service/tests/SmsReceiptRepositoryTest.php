<?php
declare(strict_types=1);

namespace Tests;

use App\Notification\Domain\SmsAttemptStatus;
use App\Notification\Infrastructure\SmsReceiptRepository;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class SmsReceiptRepositoryTest extends TestCase
{
    public function testUnknownReferenceDoesNotWrite(): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('transactional')->willReturnCallback(static fn ($callback) => $callback($db));
        $db->method('fetchAssociative')->willReturn(false);
        $db->expects(self::never())->method('executeStatement');
        self::assertFalse((new SmsReceiptRepository($db))->record('twilio', 'SM123', SmsAttemptStatus::Delivered));
    }

    public function testInvalidStatusDoesNotReachDatabase(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::never())->method('transactional');
        $this->expectException(\InvalidArgumentException::class);
        (new SmsReceiptRepository($db))->record('twilio', 'SM123', SmsAttemptStatus::Reserved);
    }

    public function testConflictingTerminalOutcomeIsAuditedButNotOverwritten(): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('transactional')->willReturnCallback(static fn ($callback) => $callback($db));
        $db->method('fetchAssociative')->willReturn(['notification_id'=>'job','attempt'=>1,'status'=>'delivered']);
        $db->expects(self::once())->method('executeStatement')->with(self::stringContains('INSERT INTO sms_delivery_receipts'), ['twilio','SM123','undeliverable'])->willReturn(1);
        self::assertFalse((new SmsReceiptRepository($db))->record('twilio', 'SM123', SmsAttemptStatus::Undeliverable));
    }
}
