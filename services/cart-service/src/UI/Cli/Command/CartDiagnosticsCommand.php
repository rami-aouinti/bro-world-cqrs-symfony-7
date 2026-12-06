<?php

declare(strict_types=1);

namespace UI\Cli\Command;

use App\Cart\Infrastructure\CartRecovery;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:cart:diagnostics', description: 'Read-only aggregate cart and recovery diagnostics')]
final class CartDiagnosticsCommand extends Command
{
    public function __construct(private readonly Connection $db, private readonly CartRecovery $recovery)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('indexes', null, InputOption::VALUE_NONE, 'Include existing cart database indexes');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $started = hrtime(true);
        $report = ['observed_at' => gmdate(DATE_ATOM)];
        $row = $this->db->fetchAssociative(
            'SELECT COUNT(*) AS total,
             COALESCE(SUM(item_count>0),0) AS nonempty,
             COALESCE(SUM(item_count=0),0) AS empty_carts,
             COALESCE(SUM(item_count),0) AS item_lines,
             COALESCE(MAX(version),0) AS max_version
             FROM customer_cart_snapshots'
        );
        $report['carts'] = array_map('intval', $row);
        $report['purchases'] = $this->db->fetchAllAssociative(
            'SELECT currency, COUNT(*) AS orders FROM customer_purchases GROUP BY currency ORDER BY currency'
        );
        $report['recovery'] = $this->recovery->stats();
        $report['recovery']['due_deliveries'] = (int) $this->db->fetchOne(
            "SELECT COUNT(*) FROM cart_recovery_deliveries WHERE status IN ('prepared','queued','unknown') AND next_attempt_at<=UTC_TIMESTAMP(6)"
        );
        $report['recovery']['inactive_nonempty_carts'] = (int) $this->db->fetchOne(
            'SELECT COUNT(*) FROM customer_cart_snapshots WHERE item_count>0 AND updated_at<=DATE_SUB(UTC_TIMESTAMP(6),INTERVAL ? MINUTE)',
            [CartRecovery::delay()]
        );
        if ($input->getOption('indexes')) {
            $report['indexes'] = $this->db->fetchAllAssociative(
                "SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME
                 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE()
                 AND TABLE_NAME IN ('customer_cart_snapshots','customer_purchases','cart_recovery_consents','cart_recovery_deliveries','enterprise_outbox','enterprise_inbox')
                 ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX"
            );
        }
        $report['duration_ms'] = (int) round((hrtime(true)-$started)/1_000_000);
        $output->writeln(json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        return self::SUCCESS;
    }
}
