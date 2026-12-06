<?php

declare(strict_types=1);

namespace UI\Cli\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:catalog:diagnostics', description: 'Read-only catalog database and backlog diagnostics')]
final class CatalogDiagnosticsCommand extends Command
{
    public function __construct(private readonly Connection $db)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('event-store', null, InputOption::VALUE_NONE, 'Include aggregate stream statistics');
        $this->addOption('indexes', null, InputOption::VALUE_NONE, 'Include existing indexes on performance-sensitive tables');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $report = ['observed_at' => gmdate(DATE_ATOM)];
        $report['products'] = [];
        foreach ($this->db->fetchAllAssociative('SELECT status, COUNT(*) AS n FROM catalog_products GROUP BY status') as $row) {
            $report['products'][$row['status']] = (int) $row['n'];
        }

        foreach (['catalog_outbox', 'catalog_pricing_outbox', 'catalog_import_results', 'catalog_price_results'] as $table) {
            $row = $this->db->fetchAssociative(
                "SELECT COUNT(*) AS pending, MIN(created_at) AS oldest_pending FROM $table WHERE published_at IS NULL"
            );
            $report['outboxes'][$table] = [
                'pending' => (int) $row['pending'],
                'oldest_pending' => $row['oldest_pending'],
            ];
        }

        $report['pricing'] = [
            'observations' => (int) $this->db->fetchOne('SELECT COUNT(*) FROM catalog_effective_price_observations'),
            'active_promotions' => (int) $this->db->fetchOne('SELECT COUNT(*) FROM catalog_promotions WHERE active=1 AND starts_at<=UTC_TIMESTAMP() AND ends_at>UTC_TIMESTAMP()'),
        ];
        $report['media'] = $this->db->fetchAllAssociative('SELECT status, processing_status, COUNT(*) AS n FROM catalog_media GROUP BY status, processing_status');
        $report['feeds'] = $this->db->fetchAllAssociative('SELECT source, COUNT(*) AS n FROM catalog_feed_products GROUP BY source');

        if ($input->getOption('event-store')) {
            $report['event_store'] = $this->db->fetchAssociative(
                'SELECT COUNT(*) AS streams, COALESCE(SUM(n),0) AS events, COALESCE(MAX(n),0) AS max_stream_size,
                 COALESCE(AVG(n),0) AS avg_stream_size, COALESCE(SUM(n>=100),0) AS streams_at_least_100,
                 COALESCE(SUM(n>=1000),0) AS streams_at_least_1000
                 FROM (SELECT uuid, COUNT(*) AS n FROM events GROUP BY uuid) stream_sizes'
            );
            $report['snapshots'] = (int) $this->db->fetchOne('SELECT COUNT(*) FROM catalog_product_snapshots');
        }

        if ($input->getOption('indexes')) {
            $report['indexes'] = $this->db->fetchAllAssociative(
                "SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, COLLATION
                 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE()
                 AND TABLE_NAME IN ('catalog_products','catalog_outbox','catalog_effective_price_observations',
                   'catalog_promotions','catalog_product_categories','catalog_product_brands',
                   'catalog_product_attribute_options','catalog_feed_products')
                 ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX"
            );
        }

        $output->writeln(json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        return self::SUCCESS;
    }
}
