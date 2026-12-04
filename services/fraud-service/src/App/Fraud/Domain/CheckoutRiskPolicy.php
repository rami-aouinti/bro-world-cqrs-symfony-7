<?php
declare(strict_types=1);
namespace App\Fraud\Domain;

/** Conservative demo policy; not a trained fraud model. */
final class CheckoutRiskPolicy
{
    public static function assess(int $cents,string $currency): array
    {
        if ($cents<0 || !in_array($currency,['EUR','GBP','USD'],true)) throw new \InvalidArgumentException('Invalid risk input');
        if ($currency!=='EUR' || $cents>=100000) return ['score'=>70,'reason'=>'Checkout policy v1: manual review'];
        return ['score'=>10,'reason'=>'Checkout policy v1: low value'];
    }
}
