<?php

declare(strict_types=1);

namespace UI\Cli;

use App\Billing\Infrastructure\Messaging\BillingOutboxRelay;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:billing:publish-outbox')]
final class PublishBillingOutboxCommand extends Command
{
    public function __construct(private readonly BillingOutboxRelay $relay)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        for ($count = 0; $count < 25; ++$count) {
            if (!$this->relay->publishOne()) {
                break;
            }
        }

        return Command::SUCCESS;
    }
}
