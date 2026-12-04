<?php
declare(strict_types=1);
namespace App\Returns\Infrastructure\Rma;
use App\Shared\Contract\Enterprise\ReturnRequested;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;
#[AsCommand(name:'app:returns:publish-support')]
final class ReturnSupportRelayCommand extends Command
{
    public function __construct(private readonly Connection $db,private readonly SenderInterface $sender) { parent::__construct(); }
    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        $count=0;
        while ($count<100 && $this->db->transactional(function (): bool {
            $row=$this->db->fetchAssociative('SELECT * FROM return_support_outbox WHERE published_at IS NULL ORDER BY return_id LIMIT 1 FOR UPDATE');
            if ($row===false) return false;
            $event=new ReturnRequested($row['return_id'],$row['order_id'],$row['owner_hash']);
            $this->sender->send(new Envelope($event,[new AmqpStamp(ReturnRequested::ROUTING_KEY,AMQP_NOPARAM,['delivery_mode'=>2])]));
            $this->db->executeStatement('UPDATE return_support_outbox SET published_at=UTC_TIMESTAMP() WHERE return_id=?',[$row['return_id']]);
            return true;
        })) ++$count;
        $output->writeln('Published events: '.$count);
        return self::SUCCESS;
    }
}
