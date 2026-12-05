<?php
declare(strict_types=1);
namespace App\Commerce;

/** Pure monetary policy: external capture evidence must come from a trusted provider adapter. */
final class OrderTenderAllocation
{
    public static function allocate(int $gross,int $gift,string $currency,?string $provider): array
    {
        if($gross<1||$gift<0||$gift>$gross||!in_array($currency,['EUR','USD','GBP'],true))
            throw new \InvalidArgumentException('Invalid tender allocation');
        if($gift>0&&$currency!=='EUR')throw new \InvalidArgumentException('Gift card currency mismatch');
        $remaining=$gross-$gift;
        if($remaining===0&&$provider!==null)throw new \InvalidArgumentException('External provider not required');
        if($remaining>0&&!in_array($provider,['stripe','paypal'],true))throw new \InvalidArgumentException('Real payment provider required');
        return ['gross_cents'=>$gross,'gift_cents'=>$gift,'external_cents'=>$remaining,'currency'=>$currency,'provider'=>$provider];
    }

    /** Do not use this with browser data or simulated payment events. */
    public static function assertSettled(array $allocation,int $confirmedGift,int $capturedExternal,string $currency,?string $provider):void
    {
        $expected=self::allocate($allocation['gross_cents'],$allocation['gift_cents'],$allocation['currency'],$allocation['provider']);
        if($confirmedGift!==$expected['gift_cents']||$capturedExternal!==$expected['external_cents']
            ||$currency!==$expected['currency']||$provider!==$expected['provider'])
            throw new \DomainException('Tender settlement mismatch');
    }

    /** Refund external tender first, never exceed either original captured tender. */
    public static function refund(array $allocation,int $alreadyGift,int $alreadyExternal,int $requested):array
    {
        $a=self::allocate($allocation['gross_cents'],$allocation['gift_cents'],$allocation['currency'],$allocation['provider']);
        if($alreadyGift<0||$alreadyGift>$a['gift_cents']||$alreadyExternal<0||$alreadyExternal>$a['external_cents']
            ||$requested<1||$requested>$a['gross_cents']-$alreadyGift-$alreadyExternal)
            throw new \DomainException('Refund exceeds available settlement');
        $external=min($requested,$a['external_cents']-$alreadyExternal);
        return ['external_cents'=>$external,'gift_cents'=>$requested-$external,'currency'=>$a['currency'],'provider'=>$a['provider']];
    }
}
