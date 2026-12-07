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

 /**
  * Aggregate exclusive RFM cohorts. No customer identifiers leave the read model.
  */
 public function rfm(string $currency, int $minimum): array
 {
    self::criteria('all', 90, $minimum, $currency);
    $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    $sql = "SELECT segment, COUNT(*) AS customers, SUM(order_count) AS paid_orders,
                   SUM(gross_minor) AS gross_minor
            FROM (
                SELECT order_count, gross_minor,
                    CASE
                        WHEN recency_days >= 180 THEN 'inactive'
                        WHEN recency_days >= 90 THEN 'at_risk'
                        WHEN recency_days < 30 AND order_count >= 3 AND gross_minor >= ? THEN 'champions'
                        WHEN order_count >= 3 THEN 'loyal'
                        WHEN recency_days < 30 AND order_count = 1 THEN 'new_buyer'
                        ELSE 'occasional'
                    END AS segment
                FROM (
                    SELECT COUNT(*) AS order_count, SUM(amount_minor) AS gross_minor,
                           GREATEST(0, TIMESTAMPDIFF(DAY, MAX(paid_at), ?)) AS recency_days
                    FROM customer_purchases
                    WHERE currency = ? AND paid_at <= ?
                    GROUP BY owner_hash
                ) purchases
            ) classified
            GROUP BY segment";
    $timestamp = $now->format('Y-m-d H:i:s');
    $rows = $this->db->fetchAllAssociative($sql, [$minimum, $timestamp, $currency, $timestamp]);
    $indexed = array_column($rows, null, 'segment');
    $items = [];
    foreach (\App\Cart\Domain\RfmSegment::cases() as $segment) {
        $row = $indexed[$segment->value] ?? [];
        $items[] = [
            'segment' => $segment->value,
            'customers' => (int) ($row['customers'] ?? 0),
            'paid_orders' => (int) ($row['paid_orders'] ?? 0),
            'gross_minor' => (int) ($row['gross_minor'] ?? 0),
        ];
    }

    $total = array_sum(array_column($items, 'customers'));
    $recommendations = array_map(
        static fn (array $item): array => \App\Cart\Domain\RfmRecommendation::forSegment(
            \App\Cart\Domain\RfmSegment::from($item['segment']), $item['customers'], $total
        ),
        $items
    );
    usort($recommendations, static fn (array $a, array $b): int => ($b['customers'] <=> $a['customers']) ?: strcmp($a['segment'], $b['segment']));

    return [
        'currency' => $currency,
        'vip_minimum_minor' => $minimum,
        'as_of' => $now->format(DATE_ATOM),
        'measurement' => 'projected_gross_paid_purchases',
        'refund_adjusted' => false,
        'total_customers' => $total,
        'recommendations' => $recommendations,
        'items' => $items,
    ];
 }
}
