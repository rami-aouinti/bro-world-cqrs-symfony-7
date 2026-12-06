<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Catalog\Infrastructure\ReadModel\{ElasticProductIndex,ProductListingCache,SearchCandidateCache};
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name: 'app:catalog:search:reindex', description: 'Rebuild product search from SQL projection during maintenance')]
final class CatalogSearchReindexCommand extends Command
{
    public function __construct(private readonly Connection $connection, private readonly ElasticProductIndex $index, private readonly ProductListingCache $listings, private readonly SearchCandidateCache $candidates) { parent::__construct(); }
    protected function configure(): void { $this->addOption('offline', null, InputOption::VALUE_NONE, 'Confirm API writes and event workers are stopped'); }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$input->getOption('offline')) { $output->writeln('Stop writes and workers first.'); return self::INVALID; }
        $this->index->reset();
        $count = 0;
        $batch = [];
        foreach ($this->connection->iterateAssociative('SELECT * FROM catalog_products ORDER BY id') as $row) {
            $batch[] = $row;
            if (count($batch) === 200) {
                $this->index->putBatch($batch);
                $count += count($batch);
                $batch = [];
            }
        }
        if ($batch !== []) {
            $this->index->putBatch($batch);
            $count += count($batch);
        }
        $this->index->refresh();
        $this->listings->invalidate('elastic');
        $this->candidates->invalidate();
        $output->writeln('Indexed: ' . $count);
        return self::SUCCESS;
    }
}
