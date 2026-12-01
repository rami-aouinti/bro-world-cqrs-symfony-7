<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Payment\Application\PaymentReconciliation;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:payment:reconcile')]
final class PaymentReconcileCommand extends Command
{
    public function __construct(private readonly PaymentReconciliation $service){parent::__construct();}
    protected function execute(InputInterface $input,OutputInterface $output):int
    {
        $cursor='';$bad=0;$checked=0;
        do {$r=$this->service->inspect(100,$cursor);$checked+=$r['checked'];$bad+=count($r['issues']);foreach($r['issues'] as $issue)$output->writeln(json_encode($issue,JSON_THROW_ON_ERROR));$cursor=$r['next_cursor'];}while($cursor!==null);
        $output->writeln('Checked: '.$checked.'; issues: '.$bad);
        return $bad===0?self::SUCCESS:self::FAILURE;
    }
}
