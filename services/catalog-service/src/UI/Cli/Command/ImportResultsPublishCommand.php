<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Shared\Contract\Enterprise\{ProductImportResult,PriceChangeResult};
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;
#[AsCommand(name:'catalog:imports:publish-results')]
final class ImportResultsPublishCommand extends Command
{
    public function __construct(private readonly Connection $db,private readonly SenderInterface $sender){parent::__construct();}
    protected function execute(InputInterface $input,OutputInterface $output):int
    {
        $published=0;
        for($n=0;$n<100;$n++){
            $sent=$this->db->transactional(function():bool{
                $r=$this->db->fetchAssociative('SELECT * FROM catalog_import_results WHERE published_at IS NULL ORDER BY created_at,request_id LIMIT 1 FOR UPDATE SKIP LOCKED');
                if(!$r)return false;
                $event=new ProductImportResult($r['request_id'],$r['connection_id'],$r['external_id'],$r['status'],$r['product_id'],$r['reason']);
                $this->sender->send(new Envelope($event,[new AmqpStamp($event->routingKey(),AMQP_NOPARAM,['delivery_mode'=>2,'message_id'=>$r['request_id']])]));
                $this->db->executeStatement('UPDATE catalog_import_results SET published_at=UTC_TIMESTAMP() WHERE request_id=?',[$r['request_id']]);
                return true;
            });
            if(!$sent)break;
            ++$published;
        }
        for($n=0;$n<100;$n++){
            $sent=$this->db->transactional(function():bool{
                $r=$this->db->fetchAssociative('SELECT * FROM catalog_price_results WHERE published_at IS NULL ORDER BY created_at,request_id LIMIT 1 FOR UPDATE SKIP LOCKED');
                if(!$r)return false;
                $event=new PriceChangeResult($r['request_id'],$r['product_id'],$r['status'],$r['reason'],$r['result_version']===null?null:(int)$r['result_version']);
                $this->sender->send(new Envelope($event,[new AmqpStamp($event->routingKey(),AMQP_NOPARAM,['delivery_mode'=>2,'message_id'=>$r['request_id']])]));
                $this->db->executeStatement('UPDATE catalog_price_results SET published_at=UTC_TIMESTAMP() WHERE request_id=?',[$r['request_id']]);
                return true;
            });
            if(!$sent)break;
            ++$published;
        }
        $output->writeln('Published import results: '.$published);
        return self::SUCCESS;
    }
}
