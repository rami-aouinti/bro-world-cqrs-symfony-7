<?php
declare(strict_types=1);

namespace App\Catalog\Infrastructure\Monitoring;

use Doctrine\DBAL\Connection;

final readonly class CatalogStorageMetrics
{
    private const TABLES = ['events', 'catalog_products', 'catalog_product_snapshots', 'catalog_outbox', 'catalog_inbox', 'catalog_pricing_outbox', 'catalog_pricing_inbox'];

    public function __construct(private Connection $db) {}

    /** InnoDB metadata estimates avoid scanning event payloads at scrape time. */
    public function prometheusLines(): array
    {
        try {
            $rows = $this->db->fetchAllAssociative(
                'SELECT TABLE_NAME AS table_name, TABLE_ROWS AS row_count, DATA_LENGTH AS data_bytes, INDEX_LENGTH AS index_bytes
                 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('
                .implode(',', array_fill(0, count(self::TABLES), '?')).')',
                self::TABLES
            );
            $lines = [
                '# TYPE catalog_storage_metrics_available gauge',
                'catalog_storage_metrics_available 1',
                '# TYPE catalog_storage_rows_estimate gauge',
                '# TYPE catalog_storage_data_bytes gauge',
                '# TYPE catalog_storage_index_bytes gauge',
            ];
            foreach ($rows as $row) {
                if (!in_array($row['table_name'], self::TABLES, true)) {
                    continue;
                }
                $label = '{table="'.$row['table_name'].'"} ';
                foreach (['rows_estimate' => 'row_count', 'data_bytes' => 'data_bytes', 'index_bytes' => 'index_bytes'] as $name => $column) {
                    if ($row[$column] !== null) {
                        $lines[] = 'catalog_storage_'.$name.$label.max(0, (int) $row[$column]);
                    }
                }
            }
            return $lines;
        } catch (\Exception) {
            return ['# TYPE catalog_storage_metrics_available gauge', 'catalog_storage_metrics_available 0'];
        }
    }
}
