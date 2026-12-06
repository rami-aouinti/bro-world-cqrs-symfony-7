<?php
declare(strict_types=1);
namespace App\Commerce;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class Coupons {
 public function __construct(private Connection $db){}
 public static function code(mixed $v):string{
  if(!is_string($v))throw new \InvalidArgumentException('Invalid coupon');
  $v=strtoupper(trim($v));if($v!==''&&!preg_match('/^[A-Z0-9_-]{3,32}$/D',$v))throw new \InvalidArgumentException('Invalid coupon code');return $v;
 }
 private function date(mixed $v):string{
  if(!is_string($v))throw new \InvalidArgumentException('UTC date required');
  $d=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z',$v,new \DateTimeZone('UTC'));
  if(!$d||$d->format('Y-m-d\TH:i:s\Z')!==$v)throw new \InvalidArgumentException('UTC date required');return $d->format('Y-m-d H:i:s');
 }
 public function list():array{
  return array_map(static function($r){$r['eligible_products']=json_decode($r['eligible_products'],true,512,JSON_THROW_ON_ERROR);return $r;},$this->db->fetchAllAssociative('SELECT c.*,(SELECT COUNT(*) FROM order_coupon_claims u WHERE u.code=c.code) AS claimed FROM order_coupons c ORDER BY c.code LIMIT 200'));
 }
 public function page(int $page,int $limit,string $term,?bool $active,?string $currency,string $sort):array{
  if($page<1||$limit<1||$limit>100||$page>intdiv(10000,$limit)||!preg_match('/^[A-Za-z0-9_-]{0,32}$/D',$term))throw new \InvalidArgumentException('Invalid coupon pagination or search');
  if($currency!==null&&!in_array($currency,['EUR','USD','GBP'],true))throw new \InvalidArgumentException('Invalid currency');
  $order=match($sort){'code'=>'c.code ASC','code_desc'=>'c.code DESC','ends'=>'c.ends_at ASC,c.code ASC','ends_desc'=>'c.ends_at DESC,c.code DESC',default=>throw new \InvalidArgumentException('Invalid coupon sort')};
  $conditions=[];$params=[];
  if($term!==''){$conditions[]="c.code LIKE ? ESCAPE '!'";$params[]=str_replace('_','!_',strtoupper($term)).'%';}
  if($active!==null){$conditions[]='c.active=?';$params[]=(int)$active;}
  if($currency!==null){$conditions[]='c.currency=?';$params[]=$currency;}
  $where=$conditions?' WHERE '.implode(' AND ',$conditions):'';
  $total=(int)$this->db->fetchOne('SELECT COUNT(*) FROM order_coupons c'.$where,$params);
  $rows=$this->db->fetchAllAssociative('SELECT c.*,(SELECT COUNT(*) FROM order_coupon_claims u WHERE u.code=c.code) AS claimed FROM order_coupons c'.$where.' ORDER BY '.$order.' LIMIT '.$limit.' OFFSET '.(($page-1)*$limit),$params);
  foreach($rows as &$row){$row['eligible_products']=json_decode($row['eligible_products'],true,512,JSON_THROW_ON_ERROR);}unset($row);
  return ['items'=>$rows,'total'=>$total,'page'=>$page,'limit'=>$limit];
 }
 public function save(string $code,array $in):array{
  $code=self::code($code);$kind=$in['kind']??null;$currency=$in['currency']??null;$amount=$in['amount']??null;$min=$in['minimum_cents']??0;$max=$in['max_uses']??0;$per=$in['per_customer']??1;$active=$in['active']??true;$eligible=$in['eligible_products']??[];
  if($code===''||!in_array($currency,['USD','EUR','GBP'],true)||!in_array($kind,['percent','fixed'],true)||!is_int($amount)||$amount<1||$amount>1000000000||($kind==='percent'&&$amount>99)||!is_int($min)||$min<0||$min>1000000000||!is_int($max)||$max<1||$max>1000000||!is_int($per)||$per<1||$per>$max||!is_bool($active)||!is_array($eligible)||!array_is_list($eligible)||count($eligible)>100)throw new \InvalidArgumentException('Invalid coupon configuration');
  foreach($eligible as $p)if(!is_string($p)||!Uuid::isValid($p))throw new \InvalidArgumentException('Invalid eligible product');
  $start=$this->date($in['starts_at']??null);$end=$this->date($in['ends_at']??null);if($start>=$end)throw new \InvalidArgumentException('Invalid validity period');
  $this->db->executeStatement('INSERT INTO order_coupons(code,currency,kind,amount,minimum_cents,starts_at,ends_at,max_uses,per_customer,eligible_products,active) VALUES(?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE currency=VALUES(currency),kind=VALUES(kind),amount=VALUES(amount),minimum_cents=VALUES(minimum_cents),starts_at=VALUES(starts_at),ends_at=VALUES(ends_at),max_uses=VALUES(max_uses),per_customer=VALUES(per_customer),eligible_products=VALUES(eligible_products),active=VALUES(active)',[$code,$currency,$kind,$amount,$min,$start,$end,$max,$per,json_encode(array_values(array_unique(array_map('strtolower',$eligible))),JSON_THROW_ON_ERROR),(int)$active]);
  return ['code'=>$code];
 }
 // Must run in the same transaction as creation of shop_orders.
 public function claim(string $code,string $id,string $owner,string $currency,array $lines,int $total):int{
  if($code==='')return 0;
  $r=$this->db->fetchAssociative('SELECT * FROM order_coupons WHERE code=? FOR UPDATE',[$code]);$now=gmdate('Y-m-d H:i:s');
  if(!$r||!(int)$r['active']||$r['currency']!==$currency||$now<$r['starts_at']||$now>=$r['ends_at']||$total<(int)$r['minimum_cents'])throw new \InvalidArgumentException('Coupon unavailable');
  if((int)$this->db->fetchOne('SELECT COUNT(*) FROM order_coupon_claims WHERE code=?',[$code])>=(int)$r['max_uses']||(int)$this->db->fetchOne('SELECT COUNT(*) FROM order_coupon_claims WHERE code=? AND owner_hash=?',[$code,$owner])>=(int)$r['per_customer'])throw new \InvalidArgumentException('Coupon usage limit reached');
  $eligible=json_decode($r['eligible_products'],true,512,JSON_THROW_ON_ERROR);$subtotal=0;
  foreach($lines as $l)if(!$l['discounted']&&(!$eligible||in_array(strtolower($l['id']),$eligible,true)))$subtotal+=$l['cents']*$l['quantity'];
  $discount=CouponDiscount::calculate($subtotal,$r['kind'],(int)$r['amount']);
  if($discount<1)throw new \InvalidArgumentException('No eligible full-price items for coupon');
  $this->db->insert('order_coupon_claims',['order_id'=>$id,'code'=>$code,'owner_hash'=>$owner,'discount_cents'=>$discount,'created_at'=>$now]);
  return $discount;
 }
 public function preview(string $code,string $owner,string $currency,array $lines,int $total):int{
  if($code==='')return 0;
  $r=$this->db->fetchAssociative('SELECT * FROM order_coupons WHERE code=?',[$code]);$now=gmdate('Y-m-d H:i:s');
  if(!$r||!(int)$r['active']||$r['currency']!==$currency||$now<$r['starts_at']||$now>=$r['ends_at']||$total<(int)$r['minimum_cents'])throw new \InvalidArgumentException('Coupon unavailable');
  // Preview is advisory: one consistent aggregate is sufficient; claim retains its locking path.
  $usage=$this->db->fetchAssociative('SELECT COUNT(*) AS total_uses,COALESCE(SUM(owner_hash=?),0) AS customer_uses FROM order_coupon_claims WHERE code=?',[$owner,$code]);
  if((int)$usage['total_uses']>=(int)$r['max_uses']||(int)$usage['customer_uses']>=(int)$r['per_customer'])throw new \InvalidArgumentException('Coupon usage limit reached');
  $eligible=json_decode($r['eligible_products'],true,512,JSON_THROW_ON_ERROR);$subtotal=0;
  foreach($lines as $l)if(!$l['discounted']&&(!$eligible||in_array(strtolower($l['id']),$eligible,true)))$subtotal+=$l['cents']*$l['quantity'];
  $discount=CouponDiscount::calculate($subtotal,$r['kind'],(int)$r['amount']);
  if($discount<1)throw new \InvalidArgumentException('No eligible full-price items for coupon');
  return $discount;
 }
 public function release(string $id):void{
  // Lock coupon before deleting a claim, same lock order as claim().
  $code=$this->db->fetchOne('SELECT code FROM order_coupon_claims WHERE order_id=?',[$id]);
  if($code!==false){$this->db->fetchOne('SELECT code FROM order_coupons WHERE code=? FOR UPDATE',[$code]);$this->db->delete('order_coupon_claims',['order_id'=>$id]);}
 }
}
