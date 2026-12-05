<?php
declare(strict_types=1);
namespace App\Notification\Infrastructure;
final class CartRecoveryCheck {
 public static function allowed(string $id,string $recipient):bool{
  if(getenv('NOTIFICATION_CART_RECOVERY_ENABLED')!=='1')return false;
  $c=curl_init('http://keycloak:8080/realms/bro-world/protocol/openid-connect/token');
  curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['grant_type'=>'client_credentials','client_id'=>'platform-cli','client_secret'=>getenv('PLATFORM_CLI_SECRET')]),CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>8]);
  try{$raw=curl_exec($c);$token=is_string($raw)?(json_decode($raw,true)['access_token']??null):null;if(!is_string($token))throw new \RuntimeException('Machine authentication unavailable');}finally{curl_close($c);}
  $c=curl_init('http://cart-service:8080/api/cart/admin/recovery-check/'.$id);
  curl_setopt_array($c,[CURLOPT_CUSTOMREQUEST=>'PUT',CURLOPT_POSTFIELDS=>json_encode(['recipient'=>$recipient],JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$token],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>8,CURLOPT_FOLLOWLOCATION=>false]);
  try{$raw=curl_exec($c);if(!is_string($raw)||curl_getinfo($c,CURLINFO_HTTP_CODE)!==200)throw new \RuntimeException('Recovery check unavailable');$r=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_bool($r['eligible']??null))throw new \RuntimeException('Invalid recovery response');return $r['eligible'];}finally{curl_close($c);}
 }
}
