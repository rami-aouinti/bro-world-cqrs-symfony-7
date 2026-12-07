<?php
declare(strict_types=1);
namespace App\Notification\Infrastructure;
use App\Notification\Application\SendNotification;
use App\Notification\Domain\NotificationStatus;
use App\Notification\Domain\FailureCategory;
use App\Notification\Domain\RetryPolicy;
use App\Notification\Domain\SmsNotification;
use App\Notification\Domain\SmsDeliveryMode;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class Queue {
 public function __construct(private Connection $db){}
 public function enqueue(SendNotification $c):array{
  if(!Uuid::isValid($c->id))throw new \InvalidArgumentException('UUID required');
  if ($c->notification instanceof SmsNotification && $c->notification->mode !== SmsDeliveryMode::Sandbox) {
   throw new \InvalidArgumentException('Live SMS is not enabled');
  }
  $mode=$c->notification instanceof SmsNotification ? $c->notification->mode->value : null;
  $payload=json_encode($c->notification->payload(),JSON_THROW_ON_ERROR);$hash=hash('sha256',$c->notification->channel().$payload);
  return $this->db->transactional(function()use($c,$payload,$hash,$mode){
   $inserted=$this->db->executeStatement("INSERT INTO notifications(id,actor_hash,request_hash,channel,payload,delivery_mode,available_at,created_at) VALUES(?,?,?,?,?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)) ON DUPLICATE KEY UPDATE id=id",[$c->id,$c->actor,$hash,$c->notification->channel(),$payload,$mode]);
   $row=$this->db->fetchAssociative('SELECT id,actor_hash,request_hash,status,delivery_mode FROM notifications WHERE id=? FOR UPDATE',[$c->id]);
   if(!$row||$row['delivery_mode']!==$mode||!hash_equals($row['actor_hash'],$c->actor)||!hash_equals($row['request_hash'],$hash))throw new \DomainException('Idempotency conflict');
   if($inserted===1)$this->event($c->id,'queued');
   return ['id'=>$row['id'],'status'=>$row['status']];
  });
 }
 public function claim():?array{
  return $this->db->transactional(function(){
   $row=$this->db->fetchAssociative("SELECT * FROM notifications WHERE (status='queued' AND available_at<=UTC_TIMESTAMP(6)) OR (status='processing' AND lease_until<UTC_TIMESTAMP(6)) ORDER BY created_at LIMIT 1 FOR UPDATE SKIP LOCKED");
   if(!$row)return null;
   if((int)$row['attempts']>=RetryPolicy::MAX_ATTEMPTS){$this->db->executeStatement("UPDATE notifications SET status='failed',lease_token=NULL,lease_until=NULL,completed_at=UTC_TIMESTAMP(6),payload=JSON_OBJECT() WHERE id=?",[$row['id']]);$this->event($row['id'],'failed',FailureCategory::LeaseExhausted,(int)$row['attempts']);return null;}
   $token=Uuid::uuid4()->toString();
   $this->db->executeStatement("UPDATE notifications SET status='processing',attempts=attempts+1,lease_token=?,lease_until=DATE_ADD(UTC_TIMESTAMP(6),INTERVAL ".RetryPolicy::LEASE_SECONDS." SECOND) WHERE id=?",[$token,$row['id']]);$this->event($row['id'],'processing',null,(int)$row['attempts']+1);$row['lease_token']=$token;$row['attempts']=(int)$row['attempts']+1;return $row;
  });
 }
 public function finish(array $job,bool $success,bool $cancelled=false,?FailureCategory $failure=null,?int $durationMs=null):void{
  $this->db->transactional(function()use($job,$success,$cancelled,$failure,$durationMs){
   $outcome=RetryPolicy::outcome((int)$job['attempts'],$success,$cancelled);
   $status=$outcome->value;
   $terminal=$outcome->isTerminal();$delay=$terminal?0:RetryPolicy::delaySeconds((int)$job['attempts']);
   $sql="UPDATE notifications SET status=?,lease_token=NULL,lease_until=NULL,available_at=DATE_ADD(UTC_TIMESTAMP(6),INTERVAL ".$delay." SECOND)".($terminal?',completed_at=UTC_TIMESTAMP(6),payload=JSON_OBJECT()':'')." WHERE id=? AND lease_token=? AND status='processing'";
   if($this->db->executeStatement($sql,[$status,$job['id'],$job['lease_token']]))$this->event($job['id'],$outcome===NotificationStatus::Queued?'retry_scheduled':$status,$success?null:($failure??FailureCategory::Unknown),(int)$job['attempts'],$durationMs);
  });
 }
 private function event(string $id,string $type,?FailureCategory $failure=null,?int $attempt=null,?int $durationMs=null):void{$this->db->executeStatement('INSERT INTO notification_events(notification_id,event_type,occurred_at,failure_category,attempt,duration_ms) VALUES(?,?,UTC_TIMESTAMP(6),?,?,?)',[$id,$type,$failure?->value,$attempt,$durationMs]);}
}
