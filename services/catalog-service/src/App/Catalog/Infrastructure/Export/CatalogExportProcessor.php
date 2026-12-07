<?php
declare(strict_types=1);

namespace App\Catalog\Infrastructure\Export;

use App\Catalog\Application\Export\CatalogExportCriteria;
use App\Catalog\Application\Worker\PermanentJobFailure;
use App\Catalog\Infrastructure\Monitoring\CatalogWorkerMetrics;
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
        private ?CatalogWorkerMetrics $metrics = null,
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
            try {
                $criteria = json_decode($job['criteria'], true, 16, JSON_THROW_ON_ERROR);
                if (!is_array($criteria)) {
                    throw new \InvalidArgumentException('Invalid export criteria');
                }
                $query = CatalogExportCriteria::query($criteria);
            } catch (\JsonException|\InvalidArgumentException $error) {
                throw new PermanentJobFailure('Invalid stored export criteria', 0, $error);
            }
            $rows = (function () use ($query, $job, &$count, &$pit): \Generator {
                $after = null;
                do {
                    $page = $this->index->cursorPage($query, $pit, $after);
                    $pit = $page['pit'];
                    $after = $page['after'];
                    foreach ($page['items'] as $row) {
                        if (++$count > self::MAX_ROWS) {
                            throw new PermanentJobFailure('Export row limit exceeded');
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
        } catch (ExportLeaseLost $e) {
            $this->metrics?->jobFailure('export', 'lease_lost');
            $this->logger->warning('Catalog export lease lost', [
                'job_id' => $job['id'], 'failure_kind' => 'lease_lost',
            ]);
        } catch (\Exception $e) {
            $permanent = $e instanceof PermanentJobFailure;
            $this->metrics?->jobFailure('export', $permanent ? 'permanent' : 'technical');
            $this->logger->error('Catalog export failed', [
                'job_id' => $job['id'],
                'exception_class' => $e::class,
                'failure_kind' => $permanent ? 'permanent' : 'technical',
            ]);
            $this->jobs->fail($job, $permanent);
        }
        return true;
    }
}
