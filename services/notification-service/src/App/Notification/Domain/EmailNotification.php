<?php
declare(strict_types=1);
namespace App\Notification\Domain;
final readonly class EmailNotification implements Notification {
 public function __construct(public string $recipient,public string $subject,public string $body,public ?string $invoiceId=null,public ?string $sha256=null,public ?string $invoiceNumber=null,public ?string $newsletterDeliveryId=null,public ?string $html=null,public ?string $cartRecoveryId=null){
  if($cartRecoveryId!==null&&(!\Ramsey\Uuid\Uuid::isValid($cartRecoveryId)||$invoiceId!==null||$newsletterDeliveryId!==null))throw new \InvalidArgumentException('Invalid cart recovery');
  if($html!==null&&($invoiceId!==null||trim($html)===''||strlen($html)>262144))throw new \InvalidArgumentException('Invalid HTML notification');
  if($newsletterDeliveryId!==null&&(!\Ramsey\Uuid\Uuid::isValid($newsletterDeliveryId)||$invoiceId!==null))throw new \InvalidArgumentException('Invalid newsletter delivery');
  if($invoiceId!==null&&(!\Ramsey\Uuid\Uuid::isValid($invoiceId)||!preg_match('/^[a-f0-9]{64}$/D',$sha256??'')||!preg_match('/^[A-Za-z0-9_-]{1,32}$/D',$invoiceNumber??'')))throw new \InvalidArgumentException('Invalid invoice attachment');
  if(!filter_var($recipient,FILTER_VALIDATE_EMAIL)||strlen($recipient)>254||preg_match('/[\r\n]/',$recipient.$subject)||trim($subject)===''||mb_strlen($subject)>180||trim($body)===''||mb_strlen($body)>10000)throw new \InvalidArgumentException('Invalid email notification');
 }
 public function channel():string{return 'email';}
 public function payload():array{return ['recipient'=>$this->recipient,'subject'=>$this->subject,'body'=>$this->body]+($this->invoiceId===null?[]:['invoice_id'=>$this->invoiceId,'sha256'=>$this->sha256,'invoice_number'=>$this->invoiceNumber])+($this->newsletterDeliveryId===null?[]:['newsletter_delivery_id'=>$this->newsletterDeliveryId])+($this->html===null?[]:['html'=>$this->html])+($this->cartRecoveryId===null?[]:['cart_recovery_id'=>$this->cartRecoveryId]);}
}
