<?php
declare(strict_types=1);
namespace UI\Console;
use App\Integration\Application\ScheduleStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'integration:schedules:tick')]
final class ScheduleCommand extends Command
{
    public function __construct(private readonly ScheduleStore $store){parent::__construct();}
    protected function execute(InputInterface $input,OutputInterface $output):int{$output->writeln('Scheduled jobs: '.$this->store->tick());return self::SUCCESS;}
}
