<?php
declare(strict_types=1);

namespace UI\Console;

use App\Integration\Application\Saas\TenantSyncScheduler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'integration:saas:sync:schedules:tick')]
final class TenantSyncScheduleCommand extends Command
{
    public function __construct(
        private readonly TenantSyncScheduler $scheduler,
        private readonly bool $syncEnabled,
        private readonly bool $schedulerEnabled,
    ) { parent::__construct(); }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->syncEnabled || !$this->schedulerEnabled) {
            return self::SUCCESS;
        }
        $output->writeln('Scheduled tenant jobs: '.$this->scheduler->tick());
        return self::SUCCESS;
    }
}
