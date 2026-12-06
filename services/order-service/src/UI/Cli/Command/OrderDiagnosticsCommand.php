<?php
declare(strict_types=1);

namespace UI\Cli\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:order:diagnostics', description: 'Read-only aggregate order workflow and outbox diagnostics')]
final class OrderDiagnosticsCommand extends Command
{
    public function __construct(private readonly Connection $db)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('indexes', null, InputOption::VALUE_NONE, 'Include indexes of critical workflow tables');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $start = hrtime(true);
        $report = [
            'observed_at' => gmdate(DATE_ATOM),
            'batch_pricing_enabled' => getenv('ORDER_BATCH_PRICING_ENABLED') === '1',
            'orders' => $this->db->fetchAllAssociative(
                'SELECT status,currency,COUNT(*) AS order_count,SUM(cents) AS amount_minor FROM shop_orders GROUP BY status,currency ORDER BY status,currency'
            ),
            'reservation_steps' => $this->db->fetchAllAssociative(
                'SELECT status,COUNT(*) AS step_count FROM order_steps GROUP BY status ORDER BY status'
            ),
            'shipment_events' => $this->db->fetchAllAssociative(
                'SELECT processing_status,COUNT(*) AS event_count FROM order_shipment_events GROUP BY processing_status ORDER BY processing_status'
            ),
            'payment_inbox' => (int)$this->db->fetchOne('SELECT COUNT(*) FROM order_payment_inbox'),
        ];
        foreach (['order_integration_outbox','order_shipment_outbox'] as $table) {
            $report['outboxes'][$table] = $this->db->fetchAssociative(
                "SELECT COUNT(*) AS total_events,
                 COALESCE(SUM(published_at IS NOT NULL),0) AS published_events,
                 COALESCE(SUM(published_at IS NULL),0) AS pending_events,
                 COALESCE(SUM(published_at IS NULL AND last_error IS NOT NULL),0) AS pending_with_error,
                 MIN(CASE WHEN published_at IS NULL THEN created_at END) AS oldest_pending_at,
                 COALESCE(MAX(CASE WHEN published_at IS NULL THEN attempts END),0) AS max_pending_attempts
                 FROM $table"
            );
        }
        $report['integration_event_types'] = $this->db->fetchAllAssociative(
            'SELECT event_type,COUNT(*) AS event_count,COALESCE(SUM(published_at IS NULL),0) AS pending_events FROM order_integration_outbox GROUP BY event_type ORDER BY event_type'
        );
        if ($input->getOption('indexes')) {
            $report['indexes'] = $this->db->fetchAllAssociative(
                "SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME
                 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE()
                 AND TABLE_NAME IN ('shop_orders','order_steps','order_payment_inbox','order_integration_outbox','order_shipment_outbox','order_shipment_events','order_coupon_claims','order_campaign_claims','gift_card_reservations')
                 ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX"
            );
        }
        $report['duration_ms'] = (int)round((hrtime(true)-$start)/1_000_000);
        $output->writeln(json_encode($report,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
        return self::SUCCESS;
    }
}
