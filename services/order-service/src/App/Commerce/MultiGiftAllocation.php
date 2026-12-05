<?php
declare(strict_types=1);
namespace App\Commerce;

/** Pure policy; monetary inputs must come from locked ledger rows, never browser balances. */
final class MultiGiftAllocation
{
    /** @param array<string,int> $balances Card IDs mapped to available cents. */
    public static function reserve(array $balances,int $gross):array
    {
        if($gross<1||count($balances)<1||count($balances)>5)throw new \InvalidArgumentException('Invalid gift allocation');
        ksort($balances,SORT_STRING);
        $remaining=$gross;$lines=[];
        foreach($balances as $id=>$balance){
            if(!is_string($id)||$id===''||!is_int($balance)||$balance<1)throw new \InvalidArgumentException('Invalid card balance');
            $amount=min($remaining,$balance);
            if($amount>0)$lines[$id]=$amount;
            $remaining-=$amount;
        }
        return ['cards'=>$lines,'gift_cents'=>$gross-$remaining,'external_cents'=>$remaining];
    }

    /** @param array<string,int> $original Confirmed allocations per card.
     * @param array<string,int> $refunded Previously credited amounts per card.
     */
    public static function refund(array $original,array $refunded,int $requested):array
    {
        if($requested<1||count($original)<1||count($original)>5||array_diff_key($refunded,$original))throw new \InvalidArgumentException('Invalid gift refund');
        ksort($original,SORT_STRING);
        $remaining=$requested;$lines=[];
        foreach($original as $id=>$amount){
            $used=$refunded[$id]??0;
            if(!is_string($id)||$id===''||!is_int($amount)||$amount<1||!is_int($used)||$used<0||$used>$amount)throw new \DomainException('Invalid original gift allocation');
            $credit=min($remaining,$amount-$used);
            if($credit>0)$lines[$id]=$credit;
            $remaining-=$credit;
        }
        if($remaining!==0)throw new \DomainException('Gift refund exceeds confirmed allocation');
        return $lines;
    }

    /** Validate and hash distinct bearer codes before database lookup. */
    public static function hashes(array $codes):array
    {
        if(!array_is_list($codes)||count($codes)<1||count($codes)>5)throw new \InvalidArgumentException('Invalid gift cards');
        $hashes=[];
        foreach($codes as $code){
            if(!is_string($code)||!preg_match('/^[a-f0-9]{64}$/D',$code))throw new \InvalidArgumentException('Invalid gift card');
            $hash=hash('sha256',$code);
            if(isset($hashes[$hash]))throw new \InvalidArgumentException('Duplicate gift card');
            $hashes[$hash]=true;
        }
        $result=array_keys($hashes);sort($result,SORT_STRING);
        return $result;
    }
}
