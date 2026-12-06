<?php
declare(strict_types=1);
namespace App\Catalog\Application\Pricing;

use Doctrine\DBAL\Connection;

final readonly class EffectivePriceHistory
{
    public function __construct(private Connection $db, private ManagePricing $pricing,private \App\Catalog\Infrastructure\Reliability\PricingOutbox $outbox) {}

    /** One observation per actual change; never invent earlier prices. */
    public function observe(string $id): bool
    {
        return $this->db->transactional(function () use ($id): bool {
            $p=$this->db->fetchAssociative("SELECT id,cents,currency FROM catalog_products WHERE id=? AND status='published' FOR UPDATE",[$id]);
            if (!$p) return false;
            $now=new \DateTimeImmutable('now',new \DateTimeZone('UTC'));
            $quote=$this->pricing->effective($p,$now->format('Y-m-d H:i:s'));
            $state=['base_cents'=>(int)$p['cents'],'effective_cents'=>(int)$quote['cents'],'currency'=>$p['currency'],'promotion_id'=>$quote['promotion']['id']??null];
            $previous=$this->db->fetchAssociative('SELECT base_cents,effective_cents,currency,promotion_id FROM catalog_effective_price_observations WHERE product_id=? ORDER BY id DESC LIMIT 1',[$id]);
            if ($previous && self::same($previous,$state)) return false;
            $this->db->insert('catalog_effective_price_observations',['product_id'=>$id,'observed_at'=>$now->format('Y-m-d H:i:s.u')]+$state);
            $this->outbox->append($id,'EffectivePriceObserved',['previous'=>$previous?:null,'current'=>$state,'observed_at'=>$now->format('Y-m-d H:i:s.u')]);
            return true;
        });
    }

    public static function same(array $previous,array $current): bool
    {
        return (int)$previous['base_cents']===(int)$current['base_cents']
            && (int)$previous['effective_cents']===(int)$current['effective_cents']
            && $previous['currency']===$current['currency']
            && $previous['promotion_id']===$current['promotion_id'];
    }

    public function scan(int $batch=100, bool $targeted=false): array
    {
        if ($batch<1 || $batch>500) throw new \InvalidArgumentException('Batch must be between 1 and 500');
        $cursor='';$scanned=0;$changes=0;
        $now=gmdate('Y-m-d H:i:s');
        do {
            if ($targeted) {
                // Conservative candidate selection: active promotions are always
                // re-evaluated in PHP; an expired/disabled previous winner is
                // also a candidate. Missing history and base changes are included.
                $ids=$this->db->fetchFirstColumn(
                    "SELECT p.id FROM catalog_products p
                     LEFT JOIN catalog_effective_price_observations h
                       ON h.id=(SELECT x.id FROM catalog_effective_price_observations x
                                WHERE x.product_id=p.id ORDER BY x.id DESC LIMIT 1)
                     WHERE p.status='published' AND p.id>? AND (
                        h.id IS NULL OR h.base_cents<>p.cents OR h.currency<>p.currency
                        OR h.effective_cents<>p.cents OR h.promotion_id IS NOT NULL
                        OR EXISTS (SELECT 1 FROM catalog_promotions promo
                                   WHERE promo.product_id=p.id AND promo.currency=p.currency
                                     AND promo.active=1 AND promo.starts_at<=? AND promo.ends_at>?)
                     ) ORDER BY p.id LIMIT ".$batch,
                    [$cursor,$now,$now]
                );
            } else {
                $ids=$this->db->fetchFirstColumn("SELECT id FROM catalog_products WHERE status='published' AND id>? ORDER BY id LIMIT ".$batch,[$cursor]);
            }
            foreach ($ids as $id) {
                $cursor=$id;++$scanned;
                if ($this->observe($id)) ++$changes;
            }
        } while (count($ids)===$batch);
        return ['scanned'=>$scanned,'changes'=>$changes,'mode'=>$targeted?'targeted':'full'];
    }
}
