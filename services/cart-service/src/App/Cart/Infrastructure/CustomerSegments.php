<?php
declare(strict_types=1);
namespace App\Cart\Infrastructure;
use Doctrine\DBAL\Connection;
final readonly class CustomerSegments {
 public function __construct(private Connection $db){}
 public static function criteria(string $segment,int $days,int $minimum,string $currency):array{
  if(!in_array($currency,['EUR','USD','GBP'],true)||$days<1||$days>3650||$minimum<1||$minimum>1000000000)throw new \InvalidArgumentException('Invalid segment criteria');
  return match($segment){
   'all'=>['1=1',[]],
   'first_time'=>['order_count=1',[]],
   'returning'=>['order_count>=2',[]],
   'vip'=>['gross_minor>=?',[$minimum]],
   'inactive'=>['last_paid_at<?',[]],
   default=>throw new \InvalidArgumentException('Unknown segment'),
  };
 }
 public function read(string $segment,string $currency,int $days,int $minimum,int $page,int $limit):array{
  if($page<1||$page>200||$limit<1||$limit>100)throw new \InvalidArgumentException('Invalid pagination');
  [$filter,$params]=self::criteria($segment,$days,$minimum,$currency);
  if($segment==='inactive')$params[]=(new \DateTimeImmutable('now',new \DateTimeZone('UTC')))->modify('-'.$days.' days')->format('Y-m-d H:i:s');
  // Monetary totals remain currency-specific; frequency and recency refer to the selected currency.
  $source='SELECT owner_hash, COUNT(*) AS order_count, SUM(amount_minor) AS gross_minor, MIN(paid_at) AS first_paid_at, MAX(paid_at) AS last_paid_at FROM customer_purchases WHERE currency=? GROUP BY owner_hash';
  $args=[$currency,...$params];
  return $this->db->transactional(function()use($source,$filter,$args,$currency,$segment,$page,$limit):array{
   $total=(int)$this->db->fetchOne("SELECT COUNT(*) FROM ($source) p WHERE $filter",$args);
   $offset=($page-1)*$limit;
   // The count and page read share the existing transaction snapshot.
   $rows=$offset>=$total?[]:$this->db->fetchAllAssociative("SELECT order_count,gross_minor,first_paid_at,last_paid_at FROM ($source) p WHERE $filter ORDER BY last_paid_at DESC,owner_hash ASC LIMIT ".$limit.' OFFSET '.$offset,$args);
   return ['items'=>array_map(static fn(array $r):array=>['order_count'=>(int)$r['order_count'],'gross_minor'=>(int)$r['gross_minor'],'first_paid_at'=>$r['first_paid_at'],'last_paid_at'=>$r['last_paid_at']],$rows),'total'=>$total,'page'=>$page,'limit'=>$limit,'currency'=>$currency,'segment'=>$segment];
  });
 }
}
