<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Marketing\Infrastructure\NewsletterRelay;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:newsletter:relay')]
final class NewsletterRelayCommand extends Command {
 public function __construct(private readonly NewsletterRelay $relay){parent::__construct();}
 protected function execute(InputInterface $input,OutputInterface $output):int{$output->writeln('Processed: '.$this->relay->run());return Command::SUCCESS;}
}
