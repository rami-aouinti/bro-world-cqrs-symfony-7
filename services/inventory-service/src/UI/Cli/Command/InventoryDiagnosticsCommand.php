<?php
declare(strict_types=1);

namespace UI\Cli\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:inventory:diagnostics', description: 'Read-only inventory backlog and consistency diagnostics')]
final class InventoryDiagnosticsCommand extends Command
{
    public function __construct(private readonly Connection $db)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('retention-days', null, InputOption::VALUE_REQUIRED, 'Age of published records to report, without deleting', '30');
        $this->addOption('event-store', null, InputOption::VALUE_NONE, 'Measure event stream sizes (full aggregation; run off peak)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $days = filter_var($input->getOption('retention-days'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3650]]);
        if ($days === false) {
            $output->writeln('<error>Retention must be between 1 and 3650 days.</error>');
            return self::INVALID;
        }
        $cutoff = gmdate('Y-m-d H:i:s', time() - $days * 86400);
        $data = ['observed_at' => gmdate(DATE_ATOM), 'retention_cutoff_utc' => $cutoff, 'outboxes' => []];
        foreach (['inventory_outbox', 'inventory_availability_outbox', 'inventory_adjustment_results'] as $table) {
            $data['outboxes'][$table] = [
                'pending' => (int) $this->db->fetchOne("SELECT COUNT(*) FROM $table WHERE published_at IS NULL"),
                'published' => (int) $this->db->fetchOne("SELECT COUNT(*) FROM $table WHERE published_at IS NOT NULL"),
                'published_before_cutoff' => (int) $this->db->fetchOne("SELECT COUNT(*) FROM $table WHERE published_at < ?", [$cutoff]),
            ];
        }
        $data['stock'] = $this->db->fetchAssociative('SELECT COUNT(*) AS products, COALESCE(SUM(closed = 1),0) AS closed_products, COALESCE(SUM(on_hand < 0 OR reserved < 0 OR reserved > on_hand),0) AS invalid_stock_rows FROM inventory_stock');
        $data['oldest_pending_adjustment'] = $this->db->fetchOne('SELECT MIN(created_at) FROM inventory_adjustment_results WHERE published_at IS NULL');
        $data['inbox_entries'] = (int) $this->db->fetchOne('SELECT COUNT(*) FROM inventory_inbox');
        if ($input->getOption('event-store')) {
            // Broadway's event table uses uuid and playhead; report only aggregates,
            // not payloads or customer/product identifiers.
            $data['event_store'] = $this->db->fetchAssociative(
                'SELECT COUNT(*) AS streams, COALESCE(SUM(event_count),0) AS events,
                 COALESCE(MAX(event_count),0) AS max_stream_size,
                 COALESCE(AVG(event_count),0) AS avg_stream_size,
                 COALESCE(SUM(event_count >= 100),0) AS streams_at_least_100,
                 COALESCE(SUM(event_count >= 1000),0) AS streams_at_least_1000
                 FROM (SELECT uuid, COUNT(*) AS event_count FROM events GROUP BY uuid) AS stream_sizes'
            );
        }
        $output->writeln(json_encode($data, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), OutputInterface::OUTPUT_RAW);
        return (int) $data['stock']['invalid_stock_rows'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
