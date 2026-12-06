<?php
declare(strict_types=1);
namespace App\Cart\Infrastructure;
use App\Cart\Domain\CustomerCartItems;
use Doctrine\DBAL\Connection;
final readonly class CustomerCart {
 public function __construct(private Connection $db){}
 public function read(string $owner):array{
  $row=$this->db->fetchAssociative('SELECT items,version,updated_at FROM customer_cart_snapshots WHERE owner_hash=?',[$owner]);
  return $row?['items'=>json_decode($row['items'],true,32,JSON_THROW_ON_ERROR),'version'=>(int)$row['version'],'updated_at'=>$row['updated_at']]:['items'=>[],'version'=>0,'updated_at'=>null];
 }
 public function write(string $owner,array $data):array{
  $items=CustomerCartItems::validate($data['items']??null);$version=$data['version']??null;
  if(!is_int($version)||$version<0)throw new \InvalidArgumentException('Version required');
  return $this->db->transactional(function()use($owner,$items,$version):array{
   $this->db->executeStatement("INSERT INTO customer_cart_snapshots(owner_hash,items,version,updated_at,item_count) VALUES(?,'[]',0,UTC_TIMESTAMP(6),0) ON DUPLICATE KEY UPDATE owner_hash=owner_hash",[$owner]);
   $row=$this->db->fetchAssociative('SELECT items,version,updated_at FROM customer_cart_snapshots WHERE owner_hash=? FOR UPDATE',[$owner]);
   // Reuse the locked snapshot for idempotent writes; no additional SQL read.
   if(json_decode($row['items'],true,32,JSON_THROW_ON_ERROR)===$items)return ['items'=>$items,'version'=>(int)$row['version'],'updated_at'=>$row['updated_at']];
   if((int)$row['version']!==$version)throw new \DomainException('Cart version conflict');
   $this->db->executeStatement('UPDATE customer_cart_snapshots SET items=?,version=version+1,updated_at=UTC_TIMESTAMP(6),item_count=? WHERE owner_hash=?',[json_encode($items,JSON_THROW_ON_ERROR),count($items),$owner]);
   return $this->read($owner);
  });
 }
 public function candidates(int $minutes):array{
  if($minutes<15||$minutes>10080)throw new \InvalidArgumentException('Invalid inactivity threshold');
  $cutoff=gmdate('Y-m-d H:i:s',time()-60*$minutes);
  $rows=$this->db->fetchAllAssociative('SELECT version,updated_at,item_count FROM customer_cart_snapshots WHERE item_count>0 AND updated_at<=? ORDER BY updated_at LIMIT 100',[$cutoff]);
  return ['items'=>$rows,'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM customer_cart_snapshots WHERE item_count>0 AND updated_at<=?',[$cutoff]),'inactivity_minutes'=>$minutes];
 }
}
