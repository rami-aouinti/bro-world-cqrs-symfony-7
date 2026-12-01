<?php
declare(strict_types=1);
namespace App\Payment\Provider;
final class StripeSignature
{
    public static function valid(string $body,string $header,string $secret,int $now): bool
    {
        if ($secret===''||strlen($header)>8192) return false;
        $timestamp=null;$signatures=[];
        foreach (explode(',',$header) as $part) {
            [$key,$value]=array_pad(explode('=',trim($part),2),2,'');
            if ($key==='t') {if ($timestamp!==null||!ctype_digit($value)||strlen($value)>12) return false;$timestamp=(int)$value;}
            if ($key==='v1') $signatures[]=$value;
        }
        if ($timestamp===null||abs($now-$timestamp)>300) return false;
        $expected=hash_hmac('sha256',$timestamp.'.'.$body,$secret);
        foreach ($signatures as $signature) if (hash_equals($expected,$signature)) return true;
        return false;
    }
}
