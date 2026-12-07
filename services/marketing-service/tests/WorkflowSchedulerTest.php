<?php

declare(strict_types=1);

namespace Tests;

use App\Marketing\Infrastructure\WorkflowScheduler;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class WorkflowSchedulerTest extends TestCase
{
    public function testFirstBatchStartsAtBeginning(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchOne')->willReturn(null);
        $db->expects(self::once())->method('fetchFirstColumn')
            ->with('SELECT id FROM marketing_workflows WHERE enabled=1 ORDER BY id LIMIT 25')
            ->willReturn(['a', 'b']);

        self::assertSame(['a', 'b'], (new WorkflowScheduler($db))->nextBatch());
    }

    public function testWrapsAtEndWithoutRepeatingIds(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchOne')->willReturn('c');
        $db->expects(self::exactly(2))->method('fetchFirstColumn')
            ->willReturnCallback(static function (string $sql, array $params): array {
                self::assertSame(['c'], $params);
                if (str_contains($sql, 'id>?')) {
                    self::assertStringEndsWith('LIMIT 25', $sql);

                    return ['d', 'e'];
                }
                self::assertStringContainsString('id<=?', $sql);
                self::assertStringEndsWith('LIMIT 23', $sql);

                return ['a', 'b', 'c'];
            });

        self::assertSame(['d', 'e', 'a', 'b', 'c'], (new WorkflowScheduler($db))->nextBatch());
    }

    public function testFullBatchDoesNotQueryWraparound(): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('fetchOne')->willReturn('cursor');
        $ids = array_map(static fn (int $id): string => 'workflow-' . $id, range(1, 25));
        $db->expects(self::once())->method('fetchFirstColumn')->willReturn($ids);

        self::assertSame($ids, (new WorkflowScheduler($db))->nextBatch());
    }

    public function testMissingStateFailsClosed(): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('fetchOne')->willReturn(false);
        $db->expects(self::never())->method('fetchFirstColumn');
        $this->expectException(\RuntimeException::class);

        (new WorkflowScheduler($db))->nextBatch();
    }

    public function testAdvancePersistsCursor(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('executeStatement')
            ->with('UPDATE marketing_workflow_scheduler SET last_workflow_id=?,updated_at=UTC_TIMESTAMP(6) WHERE id=1', ['next'])
            ->willReturn(1);

        (new WorkflowScheduler($db))->advance('next');
    }
}
