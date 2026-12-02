<?php
declare(strict_types=1);
namespace App\Notification\Domain;
final class NotificationFactory {
 public static function create(array $data):Notification{
  foreach(['channel','recipient','subject','body'] as $k){if(!is_string($data[$k]??null))throw new \InvalidArgumentException('Invalid '.$k);}
  return match($data['channel']){
   'email'=>new EmailNotification($data['recipient'],$data['subject'],$data['body']),
   'push'=>new PushNotification($data['recipient'],$data['subject'],$data['body']),
   default=>throw new \InvalidArgumentException('Unsupported channel')
  };
 }
}
