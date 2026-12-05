<?php
declare(strict_types=1);
namespace App\Commerce;

final class CampaignDiscount
{
    /** Select one rule by priority, then saving, then stable ID. Target dimensions are ORed. */
    public static function select(array $rules,array $lines,string $currency,int $total,string $now,?bool $hasPaidOrder=null): ?array
    {
        return self::candidates($rules,$lines,$currency,$total,$now,$hasPaidOrder)[0]??null;
    }

    public static function candidates(array $rules,array $lines,string $currency,int $total,string $now,?bool $hasPaidOrder=null): array
    {
        $candidates=[];
        foreach ($rules as $rule) {
            if (!is_array($rule)||!is_string($rule['id']??null)||!is_int($rule['version']??null)||!is_string($rule['name']??null)||($rule['currency']??null)!==$currency||($rule['minimum_cents']??0)>$total) continue;
            if (($rule['starts_at']??null)!==null&&$rule['starts_at']>$now||($rule['ends_at']??null)!==null&&$rule['ends_at']<=$now) continue;
            $segment=$rule['customer_segment']??'all';
            if (!in_array($segment,['all','new','returning'],true)||($segment==='new'&&$hasPaidOrder!==false)||($segment==='returning'&&$hasPaidOrder!==true)) continue;
            $bps=$rule['discount_basis_points']??null;
            $kind=$rule['discount_kind']??'percent';
            $fixed=$rule['fixed_minor']??0;
            if ($kind==='percent'&&(!is_int($bps)||$bps<1||$bps>=10000)||$kind==='fixed'&&(!is_int($fixed)||$fixed<1)||!in_array($kind,['percent','fixed'],true)) continue;
            $products=$rule['product_ids']??[];$categories=$rule['category_ids']??[];$brands=$rule['brand_ids']??[];
            if (!is_array($products)||!is_array($categories)||!is_array($brands)) continue;
            $subtotal=0;$eligible=[];
            foreach ($lines as $line) {
                if ($line['discounted']??false) continue;
                if (($products||$categories||$brands)&&!in_array($line['id'],$products,true)&&!in_array($line['brand_id']??null,$brands,true)&&!array_intersect($categories,$line['category_ids']??[])) continue;
                $subtotal+=$line['cents']*$line['quantity'];$eligible[]=$line['id'];
            }
            $discount=min($total-1,$subtotal,$kind==='fixed'?$fixed:intdiv($subtotal,10000)*$bps+intdiv(($subtotal%10000)*$bps,10000));
            $cap=(int)($rule['maximum_discount_minor']??0);
            if ($cap>0) $discount=min($discount,$cap);
            if ($discount<1) continue;
            $candidate=['campaign_id'=>$rule['id'],'campaign_version'=>$rule['version'],'campaign_name'=>$rule['name'],'discount_cents'=>$discount,'priority'=>(int)($rule['priority']??0)];
            $candidates[]=$candidate+['eligible_product_ids'=>$eligible,'max_uses'=>(int)($rule['max_uses']??0),'per_customer'=>(int)($rule['per_customer']??0),'budget_minor'=>(int)($rule['budget_minor']??0)];
        }
        usort($candidates,static fn(array $a,array $b):int=>($b['priority']<=>$a['priority'])?:($b['discount_cents']<=>$a['discount_cents'])?:strcmp($a['campaign_id'],$b['campaign_id']));
        return $candidates;
    }
}
