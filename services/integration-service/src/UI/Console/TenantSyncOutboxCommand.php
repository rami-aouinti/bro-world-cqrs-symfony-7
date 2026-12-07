<?php
declare(strict_types=1);

namespace UI\Console;

use App\Integration\Application\Saas\TenantSyncMessage;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Stamp\BusNameStamp;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;

#[AsCommand(name: 'integration:saas:sync:publish')]
final class TenantSyncOutboxCommand extends Command
{
    public function __construct(
        private readonly Connection $db,
        private readonly SenderInterface $sender,
        private readonly bool $enabled,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->enabled) {
            return self::SUCCESS;
        }
        for ($i = 0; $i < 25; ++$i) {
            $sent = $this->db->transactional(function (): bool {
                $row = $this->db->fetchAssociative("SELECT id,organization_id,draft_id FROM saas_sync_jobs WHERE status='queued' AND dispatched_at IS NULL AND (retry_at IS NULL OR retry_at<=UTC_TIMESTAMP()) ORDER BY created_at,id LIMIT 1 FOR UPDATE SKIP LOCKED");
                if (!$row) {
                    return false;
                }
                $message = new TenantSyncMessage($row['organization_id'], $row['draft_id'], $row['id']);
                $this->sender->send(new Envelope($message, [
                    new BusNameStamp('messenger.bus.event.async'),
                    new AmqpStamp('saas.tenant.sync', AMQP_NOPARAM, ['delivery_mode'=>2, 'message_id'=>$row['id']]),
                ]));
                $this->db->executeStatement('UPDATE saas_sync_jobs SET dispatched_at=UTC_TIMESTAMP(),publication_count=publication_count+1 WHERE organization_id=? AND draft_id=? AND id=?', [$row['organization_id'],$row['draft_id'],$row['id']]);
                return true;
            });
            if (!$sent) {
                break;
            }
        }
        return self::SUCCESS;
    }
}
