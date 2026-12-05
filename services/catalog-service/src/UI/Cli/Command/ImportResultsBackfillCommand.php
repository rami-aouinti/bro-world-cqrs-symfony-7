<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'catalog:imports:backfill-results')]
final class ImportResultsBackfillCommand extends Command
{
    public function __construct(private readonly Connection $db){parent::__construct();}
    protected function execute(InputInterface $input,OutputInterface $output):int
    {
        $count=$this->db->executeStatement("INSERT INTO catalog_import_results (request_id,connection_id,external_id,status,product_id,reason,created_at) SELECT e.event_id,e.connection_id,e.external_id,'imported',e.product_id,NULL,UTC_TIMESTAMP() FROM catalog_external_products e LEFT JOIN catalog_import_results r ON r.request_id=e.event_id WHERE r.request_id IS NULL ON DUPLICATE KEY UPDATE request_id=catalog_import_results.request_id");
        $output->writeln('Backfilled result rows: '.$count);
        return self::SUCCESS;
    }
}
