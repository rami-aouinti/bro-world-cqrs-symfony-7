<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Payment\Application\SandboxReconciliation;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:payment:sandbox:reconcile',description:'Reconcile sandbox payment attempts, refunds and verified webhook jobs')]
final class SandboxReconcileCommand extends Command
{
    public function __construct(private readonly SandboxReconciliation $service){parent::__construct();}
    protected function execute(InputInterface $input,OutputInterface $output):int
    {
        $result=$this->service->run();
        $output->writeln(json_encode($result,JSON_THROW_ON_ERROR));
        return $result['errors']===0?self::SUCCESS:self::FAILURE;
    }
}
