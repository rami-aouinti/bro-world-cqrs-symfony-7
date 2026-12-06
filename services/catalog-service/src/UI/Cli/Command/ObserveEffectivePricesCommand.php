<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Catalog\Application\Pricing\EffectivePriceHistory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputOption};
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name:'app:catalog:pricing:observe',description:'Record changes in observed effective catalog prices')]
final class ObserveEffectivePricesCommand extends Command
{
    public function __construct(private readonly EffectivePriceHistory $history){parent::__construct();}
    protected function configure():void{
        $this->addOption('batch',null,InputOption::VALUE_REQUIRED,'Page size','100');
        $this->addOption('targeted',null,InputOption::VALUE_NONE,'Only observe products with missing history or potentially changed effective prices');
    }
    protected function execute(InputInterface $input,OutputInterface $output):int
    {
        $batch=filter_var($input->getOption('batch'),FILTER_VALIDATE_INT);
        if($batch===false||$batch<1||$batch>500)return Command::INVALID;
        $started=hrtime(true);
        $result=$this->history->scan($batch,(bool)$input->getOption('targeted'));
        $elapsed=(hrtime(true)-$started)/1_000_000_000;
        $result['duration_ms']=(int)round($elapsed*1000);
        $result['products_per_second']=$elapsed>0?round($result['scanned']/$elapsed,2):0;
        $result['peak_memory_bytes']=memory_get_peak_usage(true);
        $output->writeln(json_encode($result,JSON_THROW_ON_ERROR));
        return Command::SUCCESS;
    }
}
