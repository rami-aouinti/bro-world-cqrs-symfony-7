<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Cart\Infrastructure\CartRecovery;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:cart:recover')]
final class CartRecoveryCommand extends Command{
 public function __construct(private readonly CartRecovery $recovery){parent::__construct();}
 protected function execute(InputInterface $input,OutputInterface $output):int{$output->writeln('Processed: '.$this->recovery->run());return Command::SUCCESS;}
}
