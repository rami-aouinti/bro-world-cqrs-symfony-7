<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Payment\Provider\{StripeSandbox,PayPalSandbox};
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputArgument};
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:payment:provider:inspect')]
final class ProviderInspectCommand extends Command
{
    public function __construct(private readonly StripeSandbox $stripe,private readonly PayPalSandbox $paypal){parent::__construct();}
    protected function configure():void {$this->addArgument('provider',InputArgument::REQUIRED)->addArgument('reference',InputArgument::REQUIRED);}
    protected function execute(InputInterface $input,OutputInterface $output):int
    {
        $provider=match($input->getArgument('provider')){'stripe'=>$this->stripe,'paypal'=>$this->paypal,default=>null};
        if (!$provider) return self::INVALID;
        $output->writeln(json_encode($provider->inspect($input->getArgument('reference')),JSON_THROW_ON_ERROR));
        return self::SUCCESS;
    }
}
