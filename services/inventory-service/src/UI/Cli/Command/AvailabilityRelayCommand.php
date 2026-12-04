<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Shared\Contract\Enterprise\StockAvailabilityChanged;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;
#[AsCommand(name:'app:inventory:publish-availability')]
final class AvailabilityRelayCommand extends Command
{
    public function __construct(private readonly Connection $db,private readonly SenderInterface $sender) { parent::__construct(); }
    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        $count=0;
        while ($count<100 && $this->db->transactional(function (): bool {
            $row=$this->db->fetchAssociative('SELECT * FROM inventory_availability_outbox WHERE published_at IS NULL ORDER BY id LIMIT 1 FOR UPDATE');
            if ($row===false) return false;
            $event=new StockAvailabilityChanged($row['product_id'],(int)$row['version'],(int)$row['available'],(bool)$row['closed']);
            $this->sender->send(new Envelope($event,[new AmqpStamp(StockAvailabilityChanged::ROUTING_KEY,AMQP_NOPARAM,['delivery_mode'=>2])]));
            $this->db->executeStatement('UPDATE inventory_availability_outbox SET published_at=UTC_TIMESTAMP() WHERE id=?',[$row['id']]);
            return true;
        })) ++$count;
        $output->writeln('Published events: '.$count);
        return self::SUCCESS;
    }
}
