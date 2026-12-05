<?php
declare(strict_types=1);
namespace App\Commerce;

final class StripeWebhookSignature
{
    public static function valid(string $raw,string $header,string $secret,int $now):bool
    {
        if (!str_starts_with($secret,'whsec_')||strlen($header)>8192) return false;
        $timestamp=null;$signatures=[];
        foreach(explode(',',$header) as $part){
            [$key,$value]=array_pad(explode('=',trim($part),2),2,'');
            if($key==='t'){
                if($timestamp!==null||!preg_match('/^[0-9]{1,10}$/D',$value))return false;
                $timestamp=(int)$value;
            }
            if($key==='v1'&&preg_match('/^[a-f0-9]{64}$/D',$value))$signatures[]=$value;
        }
        if($timestamp===null||abs($now-$timestamp)>300)return false;
        $expected=hash_hmac('sha256',$timestamp.'.'.$raw,$secret);
        foreach($signatures as $signature)if(hash_equals($expected,$signature))return true;
        return false;
    }
}
