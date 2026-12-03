<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Catalog\Infrastructure\Export\CatalogExportProcessor;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:catalog:export:process',description:'Claim and process one durable catalog export job')]
final class ProcessCatalogExportCommand extends Command
{
 public function __construct(private readonly CatalogExportProcessor $processor){parent::__construct();}
 protected function execute(InputInterface $input,OutputInterface $output):int{
  $output->writeln($this->processor->next()?'Export job processed':'No export job available');return self::SUCCESS;
 }
}
