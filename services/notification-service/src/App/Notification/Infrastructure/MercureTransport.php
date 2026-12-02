<?php
declare(strict_types=1);
namespace App\Notification\Infrastructure;
use App\Notification\Domain\{Notification,PushNotification};
final readonly class MercureTransport implements Transport {
 public function __construct(private string $url,private string $secret){}
 public function send(Notification $notification,string $id):void{
  if(!$notification instanceof PushNotification||strlen($this->secret)<32)throw new \RuntimeException('Push transport unavailable');
  $encode=static fn(string $s):string=>rtrim(strtr(base64_encode($s),'+/','-_'),'=');
  $jwt=$encode('{"alg":"HS256","typ":"JWT"}').'.'.$encode(json_encode(['mercure'=>['publish'=>[$notification->topic()]],'exp'=>time()+60],JSON_THROW_ON_ERROR));$jwt.='.'.$encode(hash_hmac('sha256',$jwt,$this->secret,true));
  $ch=curl_init($this->url);if($ch===false)throw new \RuntimeException('Push unavailable');
  try{curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['topic'=>$notification->topic(),'private'=>'on','id'=>$id,'data'=>json_encode(['id'=>$id,'title'=>$notification->subject,'body'=>$notification->body],JSON_THROW_ON_ERROR)]),CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$jwt,'Content-Type: application/x-www-form-urlencoded'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>10,CURLOPT_FOLLOWLOCATION=>false]);$result=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);if($result===false||$status<200||$status>=300)throw new \RuntimeException('Mercure delivery failed');}finally{curl_close($ch);}
 }
}
