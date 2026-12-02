<?php
declare(strict_types=1);
namespace App\Notification\Infrastructure;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:notification:consume')]
final class ConsumeCommand extends Command {
 public function __construct(private readonly Worker $worker){parent::__construct();}
 protected function execute(InputInterface $input,OutputInterface $output):int{
  $until=time()+300;while(time()<$until){if(!$this->worker->once())usleep(500000);}return self::SUCCESS;
 }
}
