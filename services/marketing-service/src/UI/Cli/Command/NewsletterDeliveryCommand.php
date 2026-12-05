<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Marketing\Infrastructure\NewsletterDelivery;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:newsletter:deliver')]
final class NewsletterDeliveryCommand extends Command {
 public function __construct(private readonly NewsletterDelivery $delivery){parent::__construct();}
 protected function execute(InputInterface $input,OutputInterface $output):int{
  $output->writeln(json_encode($this->delivery->run(),JSON_THROW_ON_ERROR));return self::SUCCESS;
 }
}
