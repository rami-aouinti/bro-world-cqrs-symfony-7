<?php
declare(strict_types=1);
namespace App\Loyalty\Infrastructure;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:loyalty:payment-summary')]
final class PaymentSummaryCommand extends Command
{
    public function __construct(private readonly Connection $db) { parent::__construct(); }
    protected function configure(): void { $this->addArgument('order',InputArgument::REQUIRED); }
    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        $order=$input->getArgument('order');
        if (!is_string($order)||!Uuid::isValid($order)) return self::INVALID;
        $rows=$this->db->fetchAllAssociative("SELECT currency, SUM(CASE WHEN status='captured' THEN amount_minor ELSE 0 END) AS captured_minor, SUM(CASE WHEN status<>'captured' THEN amount_minor ELSE 0 END) AS refunded_minor, SUM(CASE WHEN status='captured' THEN amount_minor ELSE -CAST(amount_minor AS SIGNED) END) AS net_minor FROM loyalty_payment_movements WHERE order_id=? GROUP BY currency ORDER BY currency",[strtolower($order)]);
        $output->writeln(json_encode($rows,JSON_THROW_ON_ERROR));
        return self::SUCCESS;
    }
}
