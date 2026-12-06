<?php
declare(strict_types=1);
namespace App\Catalog\Infrastructure\Reliability;
use App\Catalog\Domain\Event\PricingChanged;
use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
final readonly class PricingOutboxRelay
{
 public function __construct(private Connection $db,#[Autowire(service:'messenger.transport.pricing_events')] private SenderInterface $sender){}
 public function publishOne():bool
 {
  return $this->db->transactional(function():bool{
   $r=$this->db->fetchAssociative('SELECT * FROM catalog_pricing_outbox WHERE published_at IS NULL ORDER BY id LIMIT 1 FOR UPDATE');
   if(!$r)return false;
   $this->sender->send(new Envelope(new PricingChanged($r['event_id'],$r['product_id'],$r['event_type'],json_decode($r['payload'],true,32,JSON_THROW_ON_ERROR)),[new AmqpStamp('catalog.pricing.changed', AMQP_NOPARAM, ['delivery_mode'=>2,'message_id'=>$r['event_id']])]));
   $this->db->executeStatement('UPDATE catalog_pricing_outbox SET published_at=UTC_TIMESTAMP(6) WHERE id=?',[$r['id']]);
   return true;
  });
 }
}
