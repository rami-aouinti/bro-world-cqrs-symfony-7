<?php
declare(strict_types=1);
namespace App\Notification\Domain;
final readonly class PushNotification implements Notification {
 public function __construct(public string $recipient,public string $subject,public string $body){
  if(!preg_match('/^[a-zA-Z0-9_-]{1,128}$/D',$recipient)||trim($subject)===''||mb_strlen($subject)>180||trim($body)===''||mb_strlen($body)>10000)throw new \InvalidArgumentException('Invalid push notification');
 }
 public function channel():string{return 'push';}
 public function payload():array{return ['recipient'=>$this->recipient,'subject'=>$this->subject,'body'=>$this->body];}
 public function topic():string{return 'https://bro-world.local/notifications/users/'.rawurlencode($this->recipient);}
}
