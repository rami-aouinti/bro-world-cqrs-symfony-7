<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Enterprise;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:enterprise:backfill', description: 'Backfill missing audit outbox entries; dry run by default')]
final class BackfillCommand extends Command
{
    public function __construct(private readonly Connection $db, private readonly string $service)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Insert missing audit events');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!in_array($this->service, ['cart','marketing','procurement','loyalty','support','fraud','recommendation'], true)) {
            throw new \LogicException('Unknown enterprise service');
        }
        $table = $this->service.'_records_events';
        $query = " FROM $table e LEFT JOIN enterprise_outbox o ON o.record_id=e.record_id AND o.version=e.version WHERE o.event_id IS NULL";
        $output->writeln('Missing audit events: '.(int)$this->db->fetchOne('SELECT COUNT(*)'.$query));
        if (!$input->getOption('apply')) {
            return self::SUCCESS;
        }
        $rows = $this->db->fetchAllAssociative('SELECT e.record_id,e.version,e.status,e.created_at'.$query.' ORDER BY e.created_at,e.record_id,e.version LIMIT 1000');
        foreach ($rows as $row) {
            $id = Uuid::uuid5(Uuid::NAMESPACE_URL, 'bro-world:enterprise:'.$this->service.':'.$row['record_id'].':'.$row['version'])->toString();
            $this->db->executeStatement(
                'INSERT INTO enterprise_outbox (event_id,record_id,version,status,created_at,available_at) VALUES (?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE event_id=enterprise_outbox.event_id',
                [$id,$row['record_id'],$row['version'],$row['status'],$row['created_at']]
            );
        }
        $output->writeln('Processed audit candidates: '.count($rows).' (maximum 1000 per run)');
        return self::SUCCESS;
    }
}
