<?php
declare(strict_types=1);
namespace App\Procurement\Infrastructure;
use App\Shared\Contract\Enterprise\GoodsReceived;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;
#[AsCommand(name:'app:procurement:publish-receipts')]
final class ReceiptRelayCommand extends Command
{
    public function __construct(private readonly Connection $db,private readonly SenderInterface $sender) { parent::__construct(); }
    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        $count=0;
        while ($count<100 && $this->db->transactional(function (): bool {
            $row=$this->db->fetchAssociative('SELECT * FROM procurement_receipt_outbox WHERE published_at IS NULL ORDER BY receipt_id LIMIT 1 FOR UPDATE');
            if ($row===false) return false;
            $event=new GoodsReceived($row['receipt_id'],$row['order_id'],json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR));
            $this->sender->send(new Envelope($event,[new AmqpStamp(GoodsReceived::ROUTING_KEY,AMQP_NOPARAM,['delivery_mode'=>2,'message_id'=>$event->receiptId])]));
            $this->db->executeStatement('UPDATE procurement_receipt_outbox SET published_at=UTC_TIMESTAMP() WHERE receipt_id=?',[$event->receiptId]);
            return true;
        })) ++$count;
        $output->writeln('Published receipts: '.$count);
        return self::SUCCESS;
    }
}
