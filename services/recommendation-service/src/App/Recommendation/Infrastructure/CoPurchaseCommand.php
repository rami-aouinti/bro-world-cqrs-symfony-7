<?php
declare(strict_types=1);
namespace App\Recommendation\Infrastructure;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:recommendation:copurchases')]
final class CoPurchaseCommand extends Command
{
    public function __construct(private readonly Connection $db) { parent::__construct(); }
    protected function configure(): void { $this->addArgument('product',InputArgument::REQUIRED); }
    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        $product=$input->getArgument('product');
        if (!is_string($product) || !Uuid::isValid($product)) return self::INVALID;
        $output->writeln(json_encode($this->db->fetchAllAssociative('SELECT related_product_id,paid_orders FROM recommendation_copurchase WHERE product_id=? ORDER BY paid_orders DESC,related_product_id LIMIT 20',[strtolower($product)]),JSON_THROW_ON_ERROR));
        return self::SUCCESS;
    }
}
