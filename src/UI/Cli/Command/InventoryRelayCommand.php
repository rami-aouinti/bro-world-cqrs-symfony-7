<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Inventory\Infrastructure\InventoryRelay;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:inventory:outbox')]
final class InventoryRelayCommand extends Command
{
    public function __construct(private readonly InventoryRelay $relay) { parent::__construct(); }
    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        $n=0; while($n<100 && $this->relay->publishOne()) { ++$n; }
        $output->writeln('Published: '.$n); return self::SUCCESS;
    }
}
