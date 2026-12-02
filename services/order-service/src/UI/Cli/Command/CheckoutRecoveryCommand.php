<?php
declare(strict_types=1);

namespace UI\Cli\Command;

use App\Commerce\Checkout;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:order:recover-checkouts')]
final class CheckoutRecoveryCommand extends Command
{
    public function __construct(private readonly Connection $db, private readonly Checkout $checkout)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $orders = $this->db->fetchAllAssociative(
            "SELECT id, owner_hash, payment_choice FROM shop_orders
             WHERE payment_choice IN ('approve','decline')
               AND status IN ('pending','reserved','authorized','compensating')
               AND created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 SECOND)
               AND (recovery_after IS NULL OR recovery_after <= UTC_TIMESTAMP())
             ORDER BY recovery_after, created_at, id LIMIT 20",
        );
        foreach ($orders as $order) {
            try {
                $this->checkout->advance($order['id'], $order['owner_hash'], $order['payment_choice']);
            } catch (\RuntimeException | \JsonException) {
                $output->writeln('Checkout still pending: '.$order['id']);
            }
        }

        return self::SUCCESS;
    }
}
