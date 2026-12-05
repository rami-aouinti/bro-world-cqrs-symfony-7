<?php
declare(strict_types=1);
namespace App\Commerce;

final class CampaignDiscount
{
    /** Select one rule by priority, then saving, then stable ID. Target dimensions are ORed. */
    public static function select(array $rules,array $lines,string $currency,int $total,string $now): ?array
    {
        $best=null;
        foreach ($rules as $rule) {
            if (!is_array($rule)||!is_string($rule['id']??null)||!is_int($rule['version']??null)||!is_string($rule['name']??null)||($rule['currency']??null)!==$currency||($rule['minimum_cents']??0)>$total) continue;
            if (($rule['starts_at']??null)!==null&&$rule['starts_at']>$now||($rule['ends_at']??null)!==null&&$rule['ends_at']<=$now) continue;
            $bps=$rule['discount_basis_points']??null;
            if (!is_int($bps)||$bps<1||$bps>=10000) continue;
            $products=$rule['product_ids']??[];$categories=$rule['category_ids']??[];$brands=$rule['brand_ids']??[];
            if (!is_array($products)||!is_array($categories)||!is_array($brands)) continue;
            $subtotal=0;
            foreach ($lines as $line) {
                if ($line['discounted']??false) continue;
                if (($products||$categories||$brands)&&!in_array($line['id'],$products,true)&&!in_array($line['brand_id']??null,$brands,true)&&!array_intersect($categories,$line['category_ids']??[])) continue;
                $subtotal+=$line['cents']*$line['quantity'];
            }
            $discount=min($total-1,intdiv($subtotal,10000)*$bps+intdiv(($subtotal%10000)*$bps,10000));
            if ($discount<1) continue;
            $candidate=['campaign_id'=>$rule['id'],'campaign_version'=>$rule['version'],'campaign_name'=>$rule['name'],'discount_cents'=>$discount,'priority'=>(int)($rule['priority']??0)];
            if ($best===null||$candidate['priority']>$best['priority']||($candidate['priority']===$best['priority']&&($discount>$best['discount_cents']||($discount===$best['discount_cents']&&strcmp($candidate['campaign_id'],$best['campaign_id'])<0)))) $best=$candidate;
        }
        return $best;
    }
}
