<?php
declare(strict_types=1);
namespace App\Notification\Infrastructure;
use App\Notification\Domain\NotificationFactory;
use Psr\Log\LoggerInterface;
final readonly class Worker {
 public function __construct(private Queue $queue,private SmtpTransport $smtp,private MercureTransport $mercure,private LoggerInterface $logger,private NewsletterConsentCheck $newsletterConsent){}
 public function once():bool{
  $job=$this->queue->claim();if(!$job)return false;
  try{$n=NotificationFactory::create(['channel'=>$job['channel']]+json_decode($job['payload'],true,512,JSON_THROW_ON_ERROR),true);if($n instanceof \App\Notification\Domain\EmailNotification&&$n->newsletterDeliveryId!==null){if($n->newsletterDeliveryId!==$job['id']||!$this->newsletterConsent->allowed($n->newsletterDeliveryId,$n->recipient)){$this->queue->finish($job,false,true);return true;}}if($n instanceof \App\Notification\Domain\EmailNotification&&$n->cartRecoveryId!==null){if($n->cartRecoveryId!==$job['id']||!CartRecoveryCheck::allowed($n->cartRecoveryId,$n->recipient)){$this->queue->finish($job,false,true);return true;}}$transport=match($n->channel()){'email'=>$this->smtp,'push'=>$this->mercure};$transport->send($n,$job['id']);}catch(\Throwable){$this->logger->warning('Notification delivery failed',['id'=>$job['id'],'channel'=>$job['channel'],'attempt'=>$job['attempts']]);$this->queue->finish($job,false);return true;}
  $this->queue->finish($job,true);return true;
 }
}
