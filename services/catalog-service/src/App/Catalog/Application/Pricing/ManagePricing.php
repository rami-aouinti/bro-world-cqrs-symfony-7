<?php
declare(strict_types=1);
namespace App\Catalog\Application\Pricing;
use App\Catalog\Domain\PromotionPrice;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class ManagePricing {
 public function __construct(private Connection $db,private ?\App\Catalog\Infrastructure\Reliability\PricingOutbox $outbox=null){}
 private function product(string $id):array{
  if(!Uuid::isValid($id)||!($p=$this->db->fetchAssociative('SELECT id,cents,currency FROM catalog_products WHERE id=?',[$id])))throw new \InvalidArgumentException('Unknown product');return $p;
 }
 private function date(mixed $v):string{
  if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D',$v))throw new \InvalidArgumentException('Use UTC date YYYY-MM-DDTHH:MM:SSZ');
  $d=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z',$v,new \DateTimeZone('UTC'));
  if(!$d||$d->format('Y-m-d\TH:i:s\Z')!==$v||(int)$d->format('Y')<1000)throw new \InvalidArgumentException('Invalid date');return $d->format('Y-m-d H:i:s');
 }
 public function list(string $id):array{$this->product($id);return $this->db->fetchAllAssociative('SELECT * FROM catalog_promotions WHERE product_id=? ORDER BY starts_at DESC,id',[$id]);}
 public function save(string $id,?string $promotion,array $in,?string $actor=null):array{
  return $this->db->transactional(fn()=> $this->persist($id,$promotion,$in,$actor));
 }
 private function persist(string $id,?string $promotion,array $in,?string $actor):array{
  if(!Uuid::isValid($id)||!($p=$this->db->fetchAssociative('SELECT id,cents,currency FROM catalog_products WHERE id=? FOR UPDATE',[$id])))throw new \InvalidArgumentException('Unknown product');$now=gmdate('Y-m-d H:i:s');$before=$this->effective($p,$now);$previous=null;$name=$in['name']??null;$kind=$in['kind']??null;$amount=$in['amount']??null;$active=$in['active']??true;
  if(!is_string($name)||trim($name)===''||mb_strlen($name)>160||!is_string($kind)||!is_int($amount)||$amount>1000000000||!is_bool($active))throw new \InvalidArgumentException('Invalid promotion');
  PromotionPrice::calculate((int)$p['cents'],$kind,$amount);
  if($kind==='fixed'&&$amount>=(int)$p['cents'])throw new \InvalidArgumentException('Fixed discount must be below current base price');
  $starts=$this->date($in['starts_at']??null);$ends=$this->date($in['ends_at']??null);if($starts>=$ends)throw new \InvalidArgumentException('End must follow start');
  $row=['product_id'=>$id,'name'=>trim($name),'kind'=>$kind,'amount'=>$amount,'currency'=>$p['currency'],'starts_at'=>$starts,'ends_at'=>$ends,'active'=>(int)$active];
  if($promotion===null){$promotion=Uuid::uuid4()->toString();$this->db->insert('catalog_promotions',['id'=>$promotion]+$row);}
  else{if(!Uuid::isValid($promotion)||!($previous=$this->db->fetchAssociative('SELECT * FROM catalog_promotions WHERE id=? AND product_id=? FOR UPDATE',[$promotion,$id])))throw new \InvalidArgumentException('Unknown promotion');$this->db->update('catalog_promotions',$row,['id'=>$promotion,'product_id'=>$id]);}
  $after=$this->effective($p,$now);
  $this->db->insert('catalog_promotion_audit',['id'=>Uuid::uuid4()->toString(),'product_id'=>$id,'promotion_id'=>$promotion,'action'=>$previous===null?'created':'updated','actor_hash'=>$actor,'before_rule'=>$previous===null?null:json_encode($previous,JSON_THROW_ON_ERROR),'after_rule'=>json_encode(['id'=>$promotion]+$row,JSON_THROW_ON_ERROR),'before_cents'=>(int)$before['cents'],'after_cents'=>(int)$after['cents'],'currency'=>$p['currency'],'recorded_at'=>$now]);
  $this->outbox?->append($id,$previous===null?'PromotionCreated':'PromotionUpdated',['promotion_id'=>$promotion,'before_cents'=>(int)$before['cents'],'after_cents'=>(int)$after['cents'],'currency'=>$p['currency']]);
  return ['id'=>$promotion]+$row;
 }
 public function effective(array $p,string $now):array{
  // applyPromotions returns the input unchanged for non-positive base prices.
  if((int)$p['cents']<1)return $p;
  return $this->applyPromotions($p,$this->db->fetchAllAssociative('SELECT id,name,kind,amount,ends_at,currency FROM catalog_promotions WHERE product_id=? AND currency=? AND active=1 AND starts_at<=? AND ends_at>? ORDER BY id',[$p['id'],$p['currency'],$now,$now]));
 }
 public function applyPromotions(array $p,array $promotions):array{
  $base=(int)$p['cents'];if($base<1)return $p;
  $best=$base;$winner=null;
  foreach($promotions as $r){
   if($r['currency']!==$p['currency'])continue;
   if($r['kind']==='fixed'&&(int)$r['amount']>=$base)continue;
   $price=PromotionPrice::calculate($base,$r['kind'],(int)$r['amount']);if($price<$best||($price===$best&&$winner!==null&&strcmp($r['id'],$winner['id'])<0)){$best=$price;$winner=$r;}
  }
  $p['base_cents']=$base;$p['cents']=$best;$p['discount_cents']=$base-$best;$p['promotion']=$winner===null?null:['id'=>$winner['id'],'name'=>$winner['name'],'ends_at'=>str_replace(' ','T',$winner['ends_at']).'Z'];return $p;
 }
}
