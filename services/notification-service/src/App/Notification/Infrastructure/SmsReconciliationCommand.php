<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:notification:sms:reconcile', description: 'Process pending SMS receipts without sending messages')]
final class SmsReconciliationCommand extends Command
{
    public function __construct(private readonly SmsWebhookInbox $inbox)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum inbox items to visit', '100');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $raw = $input->getOption('limit');
        if (!is_string($raw) || !preg_match('/^[1-9][0-9]{0,3}$/D', $raw) || (int) $raw > 1000) {
            $output->writeln('<error>Limit must be between 1 and 1000.</error>');
            return self::INVALID;
        }

        $visited = 0;
        $deadline = hrtime(true) + 30_000_000_000;
        while ($visited < (int) $raw && hrtime(true) < $deadline && $this->inbox->processOne()) {
            ++$visited;
        }

        $output->writeln(sprintf('Inbox items visited: %d (includes deferred and review items)', $visited));
        return self::SUCCESS;
    }
}
