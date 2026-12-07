<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Catalog\Infrastructure\Export\CatalogExportProcessor;
use App\Catalog\Application\Worker\PersistentBatchRunner;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:catalog:export:process',description:'Claim and process one durable catalog export job')]
final class ProcessCatalogExportCommand extends Command
{
 public function __construct(private readonly CatalogExportProcessor $processor,private readonly PersistentBatchRunner $runner){parent::__construct();}
 protected function configure():void{$this->addOption('limit',null,InputOption::VALUE_REQUIRED,'Maximum jobs per batch','1');$this->addOption('watch',null,InputOption::VALUE_NONE,'Run persistent worker for up to one hour');}
 protected function execute(InputInterface $input,OutputInterface $output):int{
  $limit=filter_var($input->getOption('limit'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10]]);
  if($limit===false){$output->writeln('<error>Limit must be between 1 and 10.</error>');return self::INVALID;}
  if($input->getOption('watch')){
   $this->runner->run($this->processor->next(...),$limit,worker:'export');
   return self::SUCCESS;
  }
  $count=0;
  while($count<$limit && $this->processor->next()){
   ++$count;
   // Recycle before accepting another potentially memory-intensive job.
   if(memory_get_usage(true)>=96*1024*1024)break;
  }
  if($limit===1)$output->writeln($count?'Export job processed':'No export job available');
  else $output->writeln('Processed export jobs: '.$count);
  return self::SUCCESS;
 }
}
