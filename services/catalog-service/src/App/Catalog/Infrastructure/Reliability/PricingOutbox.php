<?php
declare(strict_types=1);
namespace App\Catalog\Infrastructure\Reliability;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class PricingOutbox
{
 public function __construct(private Connection $db){}
 /** Caller must hold the transaction containing the business change. */
 public function append(string $product,string $type,array $payload):void
 {
  $this->db->insert('catalog_pricing_outbox',['event_id'=>Uuid::uuid4()->toString(),'product_id'=>$product,'event_type'=>$type,'payload'=>json_encode($payload,JSON_THROW_ON_ERROR),'created_at'=>(new \DateTimeImmutable('now',new \DateTimeZone('UTC')))->format('Y-m-d H:i:s.u')]);
 }
}
