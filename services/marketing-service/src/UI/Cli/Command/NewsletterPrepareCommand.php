<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Marketing\Infrastructure\NewsletterAudience;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputArgument};
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:newsletter:prepare')]
final class NewsletterPrepareCommand extends Command {
 public function __construct(private readonly NewsletterAudience $audience){parent::__construct();}
 protected function configure():void{$this->addArgument('plan',InputArgument::REQUIRED);}
 protected function execute(InputInterface $input,OutputInterface $output):int{
  $output->writeln('Prepared: '.$this->audience->prepare((string)$input->getArgument('plan')));
  return Command::SUCCESS;
 }
}
