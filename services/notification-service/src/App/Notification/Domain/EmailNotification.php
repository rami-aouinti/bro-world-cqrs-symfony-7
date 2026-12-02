<?php
declare(strict_types=1);
namespace App\Notification\Domain;
final readonly class EmailNotification implements Notification {
 public function __construct(public string $recipient,public string $subject,public string $body){
  if(!filter_var($recipient,FILTER_VALIDATE_EMAIL)||strlen($recipient)>254||preg_match('/[\r\n]/',$recipient.$subject)||trim($subject)===''||mb_strlen($subject)>180||trim($body)===''||mb_strlen($body)>10000)throw new \InvalidArgumentException('Invalid email notification');
 }
 public function channel():string{return 'email';}
 public function payload():array{return ['recipient'=>$this->recipient,'subject'=>$this->subject,'body'=>$this->body];}
}
