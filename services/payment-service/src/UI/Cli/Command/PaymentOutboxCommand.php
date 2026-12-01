<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Payment\Application\PaymentOutboxRelay;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputOption};
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:payment:outbox')]
final class PaymentOutboxCommand extends Command
{
    public function __construct(private readonly PaymentOutboxRelay $relay) { parent::__construct(); }
    protected function configure(): void
    {
        $this->addOption('status',null,InputOption::VALUE_NONE)->addOption('limit',null,InputOption::VALUE_REQUIRED,'Batch size','100');
    }
    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        if ($input->getOption('status')) { $output->writeln('Pending: '.$this->relay->pending()); return self::SUCCESS; }
        $limit=filter_var($input->getOption('limit'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000]]);
        if ($limit===false) return self::INVALID;
        $count=0;
        while ($count<$limit && $this->relay->publishOne()) ++$count;
        $output->writeln('Published: '.$count);
        return self::SUCCESS;
    }
}
