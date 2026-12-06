<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Catalog\Infrastructure\Reliability\PricingOutboxRelay;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputOption};
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:catalog:pricing:outbox')]
final class PricingOutboxCommand extends Command
{
 public function __construct(private readonly PricingOutboxRelay $relay){parent::__construct();}
 protected function configure():void{$this->addOption('limit',null,InputOption::VALUE_REQUIRED,'Maximum messages','100');}
 protected function execute(InputInterface $input,OutputInterface $output):int{
  $limit=filter_var($input->getOption('limit'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10000]]);
  if($limit===false)return self::INVALID;
  $n=0;while($n<$limit&&$this->relay->publishOne())++$n;
  $output->writeln('Published: '.$n);return self::SUCCESS;
 }
}
