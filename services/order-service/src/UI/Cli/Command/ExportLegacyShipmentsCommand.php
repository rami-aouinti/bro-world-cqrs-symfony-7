<?php
declare(strict_types=1);

namespace UI\Cli\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:order:export-legacy-shipments')]
final class ExportLegacyShipmentsCommand extends Command
{
    public function __construct(private readonly Connection $db)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $cursor = '';
        do {
            $rows = $this->db->fetchAllAssociative(
                "SELECT id AS order_id, shipment_status AS status, carrier, tracking_number,
                        shipping, shipped_at, delivered_at, created_at
                 FROM shop_orders WHERE id > ? AND status='paid' AND shipment_status IS NOT NULL
                 ORDER BY id LIMIT 250",
                [$cursor],
            );
            foreach ($rows as $row) {
                $cursor = $row['order_id'];
                $row['shipping'] = json_decode($row['shipping'], true, flags: JSON_THROW_ON_ERROR);
                $output->writeln(json_encode($row, JSON_THROW_ON_ERROR), OutputInterface::OUTPUT_RAW);
            }
        } while (count($rows) === 250);

        return self::SUCCESS;
    }
}
