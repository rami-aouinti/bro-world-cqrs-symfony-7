<?php
declare(strict_types=1);
namespace App\Notification\Infrastructure;
final class NewsletterConsentCheck {
 public function allowed(string $id,string $recipient):bool {
  if(getenv('NOTIFICATION_NEWSLETTER_DELIVERY_ENABLED')!=='1')throw new \RuntimeException('Newsletter delivery disabled');
  $c=curl_init('http://keycloak:8080/realms/bro-world/protocol/openid-connect/token');curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['grant_type'=>'client_credentials','client_id'=>(getenv('NOTIFICATION_NEWSLETTER_CLIENT_SECRET')?'newsletter-consent':'platform-cli'),'client_secret'=>(getenv('NOTIFICATION_NEWSLETTER_CLIENT_SECRET')?:getenv('PLATFORM_CLI_SECRET'))]),CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>8]);
  try{$raw=curl_exec($c);$token=is_string($raw)?(json_decode($raw,true)['access_token']??null):null;}finally{curl_close($c);}
  if(!is_string($token))throw new \RuntimeException('Machine authentication unavailable');
  $c=curl_init('http://marketing-service:8080/api/marketing/admin/newsletter/delivery-check/'.$id);curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode(['recipient'=>$recipient],JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$token],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>8,CURLOPT_FOLLOWLOCATION=>false]);
  try{$raw=curl_exec($c);$status=curl_getinfo($c,CURLINFO_HTTP_CODE);if(!is_string($raw)||$status!==200)throw new \RuntimeException('Consent check unavailable');$result=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_bool($result['eligible']??null))throw new \RuntimeException('Invalid consent response');return $result['eligible'];}finally{curl_close($c);}
 }
}
