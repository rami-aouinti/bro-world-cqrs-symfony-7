<?php
declare(strict_types=1);
namespace UI\Console;
use App\Integration\Application\WebhookStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'integration:webhooks:tick')]
final class WebhookTickCommand extends Command
{
    public function __construct(private readonly WebhookStore $store){parent::__construct();}
    protected function execute(InputInterface $input,OutputInterface $output):int{$output->writeln('Webhook jobs: '.$this->store->tick());$output->writeln('Expired receipts: '.$this->store->purge());return self::SUCCESS;}
}
