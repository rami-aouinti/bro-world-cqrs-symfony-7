<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Inventory\Domain\Stock;
use App\Inventory\Domain\Repository\StockRepository;
use Broadway\Repository\AggregateNotFoundException;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:inventory:bootstrap')]
final class InventoryBootstrapCommand extends Command
{
    public function __construct(private readonly Connection $connection,private readonly StockRepository $stocks) { parent::__construct(); }
    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        $n=0;
        foreach ($this->connection->fetchAllAssociative('SELECT id,status FROM catalog_products') as $row) {
            try { $stock=$this->stocks->get($row['id']); }
            catch (AggregateNotFoundException) { $stock=Stock::open($row['id']); }
            if ($row['status']==='archived') { $stock->close(); }
            $this->stocks->store($stock); ++$n;
        }
        $output->writeln('Products checked: '.$n); return self::SUCCESS;
    }
}
