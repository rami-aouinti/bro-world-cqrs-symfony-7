<?php
declare(strict_types=1);
namespace App\Marketing\Domain;
final class NewsletterToken {
 public static function issue(string $id,string $nonce,string $purpose,string $secret):string {
  if(strlen($secret)<32||!in_array($purpose,['confirm','unsubscribe'],true))throw new \InvalidArgumentException('Invalid token configuration');
  return $id.'.'.$nonce.'.'.hash_hmac('sha256',$purpose.':'.$id.':'.$nonce,$secret);
 }
 public static function parse(string $token,string $purpose,string $secret):array {
  if(!preg_match('/^([a-f0-9-]{36})\.([a-f0-9]{64})\.([a-f0-9]{64})$/D',$token,$m)||!hash_equals(self::issue($m[1],$m[2],$purpose,$secret),$token))throw new \InvalidArgumentException('Invalid newsletter token');
  return [Campaign::uuid($m[1]),$m[2]];
 }
}
