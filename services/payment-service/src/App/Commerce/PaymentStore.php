<?php
declare(strict_types=1);
namespace App\Commerce;
use Doctrine\DBAL\Connection;
final readonly class PaymentStore {
 public function __construct(private Connection $db){}
 public function record(string $id,array $d):array {
  $status=$d['choice']==='approve'?'authorized':'declined';
  $this->db->executeStatement('INSERT INTO shop_payments(order_id,owner_hash,cents,currency,status,created_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE order_id=order_id',[$id,$d['owner_hash'],$d['cents'],$d['currency'],$status]);
  return $this->db->fetchAssociative('SELECT * FROM shop_payments WHERE order_id=?',[$id]);
 }
}
