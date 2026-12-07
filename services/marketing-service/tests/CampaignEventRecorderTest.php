<?php

declare(strict_types=1);

namespace Tests;

use App\Marketing\Infrastructure\CampaignEventRecorder;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;

final class CampaignEventRecorderTest extends TestCase
{
    private const ID = '12345678-1234-4234-8234-123456789abc';
    private const TIME = '2026-12-07 15:00:00';

    public function testRejectsWritesOutsideTransaction(): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('isTransactionActive')->willReturn(false);
        $db->expects(self::never())->method('insert');
        $this->expectException(\LogicException::class);

        (new CampaignEventRecorder($db))->record(self::ID, 2, 'active', 'actor', '{}', self::TIME);
    }

    public function testWritesHistoryAndDeterministicOutboxEvent(): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('isTransactionActive')->willReturn(true);
        $writes = [];
        $db->expects(self::exactly(2))->method('insert')
            ->willReturnCallback(static function (string $table, array $data) use (&$writes): int {
                $writes[$table] = $data;

                return 1;
            });

        (new CampaignEventRecorder($db))->record(self::ID, 2, 'active', 'actor', '{}', self::TIME);

        self::assertSame(['marketing_records_events', 'enterprise_outbox'], array_keys($writes));
        self::assertSame([
            'record_id' => self::ID,
            'version' => 2,
            'status' => 'active',
            'actor_hash' => hash('sha256', 'actor'),
            'payload' => '{}',
            'created_at' => self::TIME,
        ], $writes['marketing_records_events']);
        self::assertSame([
            'event_id' => Uuid::uuid5(Uuid::NAMESPACE_URL, 'bro-world:enterprise:marketing:' . self::ID . ':2')->toString(),
            'record_id' => self::ID,
            'version' => 2,
            'status' => 'active',
            'created_at' => self::TIME,
            'available_at' => self::TIME,
        ], $writes['enterprise_outbox']);
    }

    public function testOutboxFailurePropagatesToOwningTransaction(): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('isTransactionActive')->willReturn(true);
        $db->expects(self::exactly(2))->method('insert')
            ->willReturnCallback(static function (string $table): int {
                if ($table === 'enterprise_outbox') {
                    throw new \RuntimeException('Outbox unavailable');
                }

                return 1;
            });
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Outbox unavailable');

        (new CampaignEventRecorder($db))->record(self::ID, 2, 'active', 'actor', '{}', self::TIME);
    }
}
