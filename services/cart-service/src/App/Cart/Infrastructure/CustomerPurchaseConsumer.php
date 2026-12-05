<?php
declare(strict_types=1);
namespace App\Cart\Infrastructure;
use App\Cart\Domain\{Cart,CustomerCartItems};
use App\Shared\Contract\Commerce\CustomerPurchaseRecorded;
use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'customer_purchases')]
final readonly class CustomerPurchaseConsumer {
 public function __construct(private Connection $db){}
 public function __invoke(CustomerPurchaseRecorded $event):void{
  Cart::uuid($event->orderId);
  if(!preg_match('/^[a-f0-9]{64}$/D',$event->ownerHash)||!in_array($event->currency,['EUR','USD','GBP'],true)||$event->amountMinor<0)throw new \InvalidArgumentException('Invalid purchase');
  $items=CustomerCartItems::validate($event->items);
  $created=new \DateTimeImmutable($event->createdAt,new \DateTimeZone('UTC'));
  $paid=new \DateTimeImmutable($event->paidAt,new \DateTimeZone('UTC'));
  $this->db->transactional(function()use($event,$items,$created,$paid):void{
   $inserted=$this->db->executeStatement('INSERT IGNORE INTO customer_purchases(order_id,owner_hash,currency,amount_minor,paid_at) VALUES(?,?,?,?,?)',[$event->orderId,$event->ownerHash,$event->currency,$event->amountMinor,$paid->format('Y-m-d H:i:s.u')]);
   if(!$inserted)return;
   $row=$this->db->fetchAssociative('SELECT items,updated_at FROM customer_cart_snapshots WHERE owner_hash=? FOR UPDATE',[$event->ownerHash]);
   if(!$row)return;
   // Conservative: never subtract from a cart modified at or after order creation.
   if(new \DateTimeImmutable($row['updated_at'],new \DateTimeZone('UTC')) >= $created)return;
   $current=CustomerCartItems::validate(json_decode($row['items'],true,32,JSON_THROW_ON_ERROR));
   $remaining=self::subtract($current,$items);
   if($remaining===$current)return;
   $this->db->executeStatement('UPDATE customer_cart_snapshots SET items=?,item_count=?,version=version+1,updated_at=UTC_TIMESTAMP(6) WHERE owner_hash=?',[json_encode($remaining,JSON_THROW_ON_ERROR),count($remaining),$event->ownerHash]);
  });
 }
 public static function subtract(array $current,array $purchased):array{
  $quantities=array_column($purchased,'quantity','id');$remaining=[];
  foreach($current as $item){$item['quantity']-=($quantities[$item['id']]??0);if($item['quantity']>0)$remaining[]=$item;}
  return $remaining;
 }
}
