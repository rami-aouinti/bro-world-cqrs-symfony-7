<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Shipping\Application\ShipmentIntegrationOutboxRelay;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:shipping:integration-outbox')]
final class ShipmentIntegrationOutboxCommand extends Command
{
    public function __construct(private readonly ShipmentIntegrationOutboxRelay $relay){parent::__construct();}
    protected function execute(InputInterface $input,OutputInterface $output):int {
        $count=0;while($count<100&&$this->relay->publishOne())++$count;
        $output->writeln('Published shipment integration events: '.$count);
        return self::SUCCESS;
    }
}
