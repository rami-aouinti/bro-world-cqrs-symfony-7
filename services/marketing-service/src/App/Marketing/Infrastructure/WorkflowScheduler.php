<?php

declare(strict_types=1);

namespace App\Marketing\Infrastructure;

use Doctrine\DBAL\Connection;

final readonly class WorkflowScheduler
{
    private const BATCH_SIZE = 25;

    public function __construct(private Connection $db)
    {
    }

    /**
     * Called under the newsletter-delivery advisory lock.
     *
     * @return list<string>
     */
    public function nextBatch(): array
    {
        $cursor = $this->db->fetchOne(
            'SELECT last_workflow_id FROM marketing_workflow_scheduler WHERE id=1'
        );

        if ($cursor === false) {
            throw new \RuntimeException('Workflow scheduler state is missing');
        }

        $ids = $cursor === null
            ? $this->db->fetchFirstColumn(
                'SELECT id FROM marketing_workflows WHERE enabled=1 ORDER BY id LIMIT ' . self::BATCH_SIZE
            )
            : $this->db->fetchFirstColumn(
                'SELECT id FROM marketing_workflows WHERE enabled=1 AND id>? ORDER BY id LIMIT ' . self::BATCH_SIZE,
                [$cursor]
            );

        if ($cursor !== null && count($ids) < self::BATCH_SIZE) {
            $remaining = self::BATCH_SIZE - count($ids);
            $ids = array_merge($ids, $this->db->fetchFirstColumn(
                'SELECT id FROM marketing_workflows WHERE enabled=1 AND id<=? ORDER BY id LIMIT ' . $remaining,
                [$cursor]
            ));
        }

        return array_values(array_map(static fn (mixed $id): string => (string) $id, $ids));
    }

    public function advance(string $id): void
    {
        $this->db->executeStatement(
            'UPDATE marketing_workflow_scheduler SET last_workflow_id=?,updated_at=UTC_TIMESTAMP(6) WHERE id=1',
            [$id]
        );
    }
}
