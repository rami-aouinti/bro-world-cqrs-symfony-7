<?php
declare(strict_types=1);
namespace UI\Console;
use App\Shared\Contract\Enterprise\{ProductImportRequested,PriceChangeRequested,StockAdjustmentRequested};
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;
#[AsCommand(name:'integration:imports:publish')]
final class ImportOutboxCommand extends Command
{
    public function __construct(private readonly Connection $db,private readonly SenderInterface $sender,private readonly SenderInterface $stockSender){parent::__construct();}
    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        for($n=0;$n<100;$n++){
            $sent=$this->db->transactional(function():bool{
                $r=$this->db->fetchAssociative('SELECT * FROM integration_import_outbox WHERE published_at IS NULL ORDER BY created_at,event_id LIMIT 1 FOR UPDATE SKIP LOCKED');
                if(!$r)return false;
                $p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
                $event=new ProductImportRequested($r['event_id'],$r['connection_id'],$r['external_id'],$p['name'],$p['sku'],$p['description'],$p['cents'],$p['currency']);
                $this->sender->send(new Envelope($event,[new AmqpStamp($event->routingKey(),AMQP_NOPARAM,['delivery_mode'=>2,'message_id'=>$r['event_id']])]));
                $this->db->executeStatement('UPDATE integration_import_outbox SET published_at=UTC_TIMESTAMP() WHERE event_id=?',[$r['event_id']]);
                return true;
            });
            if(!$sent)break;
        }
        for($n=0;$n<100;$n++){
            $sent=$this->db->transactional(function():bool{
                $r=$this->db->fetchAssociative('SELECT * FROM integration_price_requests WHERE published_at IS NULL AND result_status IS NULL ORDER BY created_at,event_id LIMIT 1 FOR UPDATE SKIP LOCKED');
                if(!$r)return false;
                $policy=$this->db->fetchAssociative('SELECT version,policy FROM integration_sync_policies WHERE connection_id=?',[$r['connection_id']]);
                $enabled=$this->db->fetchOne('SELECT enabled FROM integration_connections WHERE id=?',[$r['connection_id']]);
                if(!$enabled||(int)($policy['version']??0)!==(int)$r['policy_version']||($policy&&json_decode($policy['policy'],true,512,JSON_THROW_ON_ERROR)['price']==='internal')){
                    $this->db->executeStatement("UPDATE integration_price_requests SET result_status='rejected',reason='policy_changed',confirmed_at=UTC_TIMESTAMP() WHERE event_id=?",[$r['event_id']]);
                    return true;
                }
                $event=new PriceChangeRequested($r['event_id'],$r['connection_id'],$r['external_id'],$r['product_id'],(int)$r['expected_version'],(int)$r['expected_cents'],(int)$r['new_cents'],$r['currency']);
                $this->sender->send(new Envelope($event,[new AmqpStamp($event->routingKey(),AMQP_NOPARAM,['delivery_mode'=>2,'message_id'=>$r['event_id']])]));
                $this->db->executeStatement('UPDATE integration_price_requests SET published_at=UTC_TIMESTAMP() WHERE event_id=?',[$r['event_id']]);
                return true;
            });
            if(!$sent)break;
        }
        for($n=0;$n<100;$n++){
            $sent=$this->db->transactional(function():bool{
                $r=$this->db->fetchAssociative('SELECT * FROM integration_stock_requests WHERE published_at IS NULL AND result_status IS NULL ORDER BY created_at,event_id LIMIT 1 FOR UPDATE SKIP LOCKED');
                if(!$r)return false;
                $policy=$this->db->fetchAssociative('SELECT version,policy FROM integration_sync_policies WHERE connection_id=?',[$r['connection_id']]);
                $enabled=$this->db->fetchOne('SELECT enabled FROM integration_connections WHERE id=?',[$r['connection_id']]);
                if(!$enabled||(int)($policy['version']??0)!==(int)$r['policy_version']||($policy&&json_decode($policy['policy'],true,512,JSON_THROW_ON_ERROR)['stock']==='internal')){
                    $this->db->executeStatement("UPDATE integration_stock_requests SET result_status='rejected',reason='policy_changed',confirmed_at=UTC_TIMESTAMP() WHERE event_id=?",[$r['event_id']]);
                    return true;
                }
                $event=new StockAdjustmentRequested($r['event_id'],$r['connection_id'],$r['external_id'],$r['product_id'],(int)$r['expected_version'],(int)$r['expected_on_hand'],(int)$r['new_on_hand']);
                $this->stockSender->send(new Envelope($event,[new AmqpStamp($event->routingKey(),AMQP_NOPARAM,['delivery_mode'=>2,'message_id'=>$r['event_id']])]));
                $this->db->executeStatement('UPDATE integration_stock_requests SET published_at=UTC_TIMESTAMP() WHERE event_id=?',[$r['event_id']]);
                return true;
            });
            if(!$sent)break;
        }
        return self::SUCCESS;
    }
}
