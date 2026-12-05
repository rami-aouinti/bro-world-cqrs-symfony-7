<?php
declare(strict_types=1);
namespace App\Notification\Domain;
final class NotificationFactory {
 public static function create(array $data,bool $trustedQueue=false):Notification{
  foreach(['channel','recipient','subject','body'] as $k){if(!is_string($data[$k]??null))throw new \InvalidArgumentException('Invalid '.$k);}
  if(array_key_exists('html',$data)&&!is_string($data['html']))throw new \InvalidArgumentException('Invalid HTML');
  return match($data['channel']){
   'email'=>new EmailNotification($data['recipient'],$data['subject'],$data['body'],$trustedQueue?($data['invoice_id']??null):null,$trustedQueue?($data['sha256']??null):null,$trustedQueue?($data['invoice_number']??null):null,$data['newsletter_delivery_id']??null,is_string($data['html']??null)?$data['html']:null,$data['cart_recovery_id']??null),
   'push'=>new PushNotification($data['recipient'],$data['subject'],$data['body']),
   default=>throw new \InvalidArgumentException('Unsupported channel')
  };
 }
}
