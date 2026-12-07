<?php
declare(strict_types=1);

namespace App\Catalog\Infrastructure\Export;

use App\Catalog\Application\Export\CatalogExportCriteria;
use App\Catalog\Infrastructure\ReadModel\ElasticProductIndex;
use Psr\Log\LoggerInterface;

final readonly class CatalogExportProcessor
{
    private const MAX_ROWS = 50000;

    public function __construct(
        private CatalogExportJobs $jobs,
        private CatalogWorkbook $workbook,
        private ElasticProductIndex $index,
        private LoggerInterface $logger,
    ) {}

    public function next(): bool
    {
        $job = $this->jobs->claim();
        if (!$job) {
            return false;
        }
        $count = 0;
        $pit = null;
        try {
            $query = CatalogExportCriteria::query(json_decode($job['criteria'], true, 16, JSON_THROW_ON_ERROR));
            $rows = (function () use ($query, $job, &$count, &$pit): \Generator {
                $after = null;
                do {
                    $page = $this->index->cursorPage($query, $pit, $after);
                    $pit = $page['pit'];
                    $after = $page['after'];
                    foreach ($page['items'] as $row) {
                        if (++$count > self::MAX_ROWS) {
                            throw new \DomainException('Export row limit exceeded');
                        }
                        yield $row;
                    }
                    $this->jobs->progress($job, $count);
                } while ($page['hasNext']);
            })();
            try {
                $bytes = $this->workbook->render($rows);
            } finally {
                unset($rows);
                if ($pit !== null) {
                    $this->index->closeCursor($pit);
                    $pit = null;
                }
            }
            $this->jobs->complete($job, $count, $bytes);
        } catch (\Throwable $e) {
            $this->logger->error('Catalog export failed', [
                'job_id' => $job['id'],
                'exception_class' => $e::class,
            ]);
            $this->jobs->fail($job);
        }
        return true;
    }
}
