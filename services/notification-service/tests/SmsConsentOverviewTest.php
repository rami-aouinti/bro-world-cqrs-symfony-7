<?php
declare(strict_types=1);

namespace Tests;

use App\Notification\Infrastructure\SmsConsentRepository;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class SmsConsentOverviewTest extends TestCase
{
    public function testMissingPurposeDefaultsToDenied(): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('fetchAllAssociative')->willReturn([['purpose'=>'transactional','granted'=>'1','updated_at'=>'2026-12-07 22:00:00']]);
        $items = (new SmsConsentRepository($db))->overview(str_repeat('a',64));
        self::assertTrue($items[0]['granted']);
        self::assertFalse($items[1]['granted']);
        self::assertNull($items[1]['updated_at']);
    }

    public function testHistoryOmitsActorAndUsesBoundRecipient(): void
    {
        $key = str_repeat('b',64);
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchAllAssociative')->with(self::stringContains('LIMIT 26 OFFSET 25'),[$key])->willReturn([['id'=>'1','purpose'=>'marketing','granted'=>'0','occurred_at'=>'2026-12-07 22:00:00']]);
        $result = (new SmsConsentRepository($db))->history($key,2);
        self::assertFalse($result['items'][0]['granted']);
        self::assertFalse($result['has_more']);
    }
}
