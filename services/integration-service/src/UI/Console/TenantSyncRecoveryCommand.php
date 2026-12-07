<?php
declare(strict_types=1);

namespace UI\Console;

use App\Integration\Application\Saas\TenantSyncRecovery;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name:'integration:saas:sync:recovery:tick')]
final class TenantSyncRecoveryCommand extends Command
{
    public function __construct(private readonly TenantSyncRecovery $recovery,private readonly bool $syncEnabled,private readonly bool $recoveryEnabled)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        if (!$this->syncEnabled||!$this->recoveryEnabled) return self::SUCCESS;
        $result=$this->recovery->tick();
        $output->writeln(sprintf('Requeued: %d; Failed: %d; Pending republication: %d',$result['requeued'],$result['failed'],$result['republished_pending']));
        return self::SUCCESS;
    }
}
