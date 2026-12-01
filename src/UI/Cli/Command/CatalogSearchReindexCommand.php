<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Catalog\Infrastructure\ReadModel\ElasticProductIndex;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name: 'app:catalog:search:reindex', description: 'Rebuild product search from SQL projection during maintenance')]
final class CatalogSearchReindexCommand extends Command
{
    public function __construct(private readonly Connection $connection, private readonly ElasticProductIndex $index) { parent::__construct(); }
    protected function configure(): void { $this->addOption('offline', null, InputOption::VALUE_NONE, 'Confirm API writes and event workers are stopped'); }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$input->getOption('offline')) { $output->writeln('Stop writes and workers first.'); return self::INVALID; }
        $this->index->reset();
        $count = 0;
        foreach ($this->connection->iterateAssociative('SELECT * FROM catalog_products ORDER BY id') as $row) { $this->index->put($row); ++$count; }
        $this->index->refresh();
        $output->writeln('Indexed: ' . $count);
        return self::SUCCESS;
    }
}
