<?php
declare(strict_types=1);
namespace App\Integration\Application;
final class WebhookSignature
{
    public static function valid(string $secret,string $timestamp,string $signature,string $body,int $now):bool
    {
        if(!preg_match('/^[0-9]{10}$/D',$timestamp)||abs($now-(int)$timestamp)>300||!preg_match('/^sha256=[a-f0-9]{64}$/D',$signature)||strlen($body)>65536)return false;
        return hash_equals('sha256='.hash_hmac('sha256',$timestamp.'.'.$body,$secret),$signature);
    }
}
