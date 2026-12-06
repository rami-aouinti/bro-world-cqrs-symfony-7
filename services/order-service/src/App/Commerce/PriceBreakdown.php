<?php
declare(strict_types=1);
namespace App\Commerce;

final class PriceBreakdown
{
    /** Preserve catalog and tier savings separately from order-level discounts. */
    public static function line(array $product,int $quantity):array
    {
        $catalog=(int)$product['cents'];
        $base=(int)($product['base_cents']??$catalog);
        if($quantity<1||$catalog<1||$base<$catalog)throw new \InvalidArgumentException('Invalid catalog price');
        $unit=$catalog;
        foreach($product['price_tiers']??[] as $tier){
            if($quantity>=(int)$tier['min_quantity'])$unit=min($unit,(int)$tier['cents']);
        }
        if($unit<1)throw new \RuntimeException('Invalid tier price');
        $promotion=$product['promotion']??null;
        return ['cents'=>$unit,'base_cents'=>$base,'discounted'=>$unit<$base,
            'catalog_unit_cents'=>$catalog,'catalog_discount_cents'=>($base-$catalog)*$quantity,
            'tier_discount_cents'=>($catalog-$unit)*$quantity,
            'promotion'=>is_array($promotion)&&$catalog<$base?array_intersect_key($promotion,array_flip(['id','name','ends_at'])):null];
    }

    /** Compare only the customer-confirmed total and currency; never use client prices for charging. */
    public static function assertExpected(?array $expected,int $gross,string $currency):void
    {
        if($expected!==null&&($expected['cents']!==$gross||$expected['currency']!==$currency)){
            throw new \InvalidArgumentException('Checkout price changed; review the new quote');
        }
    }

    /** Historic orders use stored line prices only. Unknown legacy split is not invented. */
    public static function summarize(array $lines,int $gross):array
    {
        $base=0;$subtotal=0;$catalog=0;$tier=0;$splitKnown=true;
        foreach($lines as $line){
            $q=(int)$line['quantity'];$unit=(int)$line['cents'];$regular=(int)($line['base_cents']??$unit);
            $base+=max($regular,$unit)*$q;$subtotal+=$unit*$q;
            if(!isset($line['catalog_discount_cents'],$line['tier_discount_cents']))$splitKnown=false;
            else{$catalog+=(int)$line['catalog_discount_cents'];$tier+=(int)$line['tier_discount_cents'];}
        }
        return ['base_subtotal_cents'=>$base,'subtotal_cents'=>$subtotal,'product_discount_cents'=>$base-$subtotal,
            'catalog_discount_cents'=>$splitKnown?$catalog:null,'tier_discount_cents'=>$splitKnown?$tier:null,
            'order_discount_cents'=>max(0,$subtotal-$gross),'total_discount_cents'=>max(0,$base-$gross),'gross_cents'=>$gross];
    }
}
