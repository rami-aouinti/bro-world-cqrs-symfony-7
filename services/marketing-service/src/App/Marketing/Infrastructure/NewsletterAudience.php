<?php
declare(strict_types=1);
namespace App\Marketing\Infrastructure;
use App\Marketing\Domain\Campaign;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class NewsletterAudience
{
 public function __construct(private Connection $db){}
 /** Explicit approval. The immutable plan snapshot is already persisted. */
 public function approve(string $id):void {
  $id=Campaign::uuid($id);
  $this->db->transactional(function()use($id):void{
   $plan=$this->db->fetchAssociative('SELECT status,scheduled_at,payload FROM newsletter_mail_plans WHERE id=? FOR UPDATE',[$id]);
   if(!$plan)throw new \InvalidArgumentException('Unknown plan');
   if($plan['status']==='approved')return;
   if($plan['status']!=='draft'||$plan['scheduled_at']<=gmdate('Y-m-d H:i:s'))throw new \DomainException('Plan cannot be approved');
   $this->db->update('newsletter_mail_plans',['status'=>'approved'],['id'=>$id]);
  });
 }
 /** Change only plans whose audience has not begun preparation. Reschedule requires fresh approval. */
 public function scheduleAction(string $id, mixed $date, bool $now):void {
  $id=Campaign::uuid($id);
  if($now && getenv('MARKETING_NEWSLETTER_DELIVERY_ENABLED')!=='1')throw new \DomainException('Delivery disabled');
  $scheduled=$now?null:\App\Marketing\Domain\NewsletterTemplate::schedule($date);
  $this->db->transactional(function()use($id,$scheduled,$now):void{
   $plan=$this->db->fetchAssociative('SELECT status,scheduled_at,payload FROM newsletter_mail_plans WHERE id=? FOR UPDATE',[$id]);
   if(!$plan)throw new \InvalidArgumentException('Unknown plan');
   if(isset(json_decode($plan['payload'],true,32,JSON_THROW_ON_ERROR)['automation_subscription_id'])||!in_array($plan['status'],['draft','approved'],true)||$this->db->fetchOne('SELECT 1 FROM newsletter_deliveries WHERE plan_id=? LIMIT 1',[$id]))throw new \DomainException('Audience already started');
   if($now&&$plan['status']==='approved'&&$plan['scheduled_at']<=gmdate('Y-m-d H:i:s'))return;
   if(!$now&&$scheduled<=gmdate('Y-m-d H:i:s'))throw new \DomainException('Schedule expired');
   $this->db->update('newsletter_mail_plans',['scheduled_at'=>$now?gmdate('Y-m-d H:i:s'):$scheduled,'status'=>$now?'approved':'draft'],['id'=>$id]);
  });
 }
 /** Bounded, resumable preparation. Never sends messages. */
 public function prepare(string $id,int $limit=100):int {
  $id=Campaign::uuid($id);
  if($limit<1||$limit>500)throw new \InvalidArgumentException('Invalid batch size');
  return $this->db->transactional(function()use($id,$limit):int{
   $plan=$this->db->fetchAssociative('SELECT * FROM newsletter_mail_plans WHERE id=? FOR UPDATE',[$id]);
   if(!$plan||$plan['status']!=='approved'||$plan['scheduled_at']>gmdate('Y-m-d H:i:s'))return 0;
   $payload=json_decode($plan['payload'],true,32,JSON_THROW_ON_ERROR);
   [$condition,$params]=\App\Marketing\Domain\NewsletterSegment::condition($payload['segment']??'all',$plan['scheduled_at']);
   $rows=[];
   if(!isset($payload['automation_subscription_id']))$rows=$this->db->fetchAllAssociative("SELECT s.id,s.token_nonce FROM newsletter_subscriptions s WHERE s.status='confirmed' AND s.locale=? AND s.token_nonce IS NOT NULL AND s.confirmed_at<=? AND NOT EXISTS (SELECT 1 FROM newsletter_deliveries d WHERE d.plan_id=? AND d.subscription_id=s.id)".$condition." ORDER BY s.id LIMIT ".$limit,array_merge([$payload['locale'],$plan['scheduled_at'],$id],$params));
   if(isset($payload['automation_subscription_id'])){
    // A targeted plan must never fall back to the full mailing list.
    $rows=$this->db->fetchAllAssociative("SELECT s.id,s.token_nonce FROM newsletter_subscriptions s WHERE s.id=? AND s.token_nonce=? AND s.status='confirmed' AND s.locale=? AND s.confirmed_at<=? AND NOT EXISTS (SELECT 1 FROM newsletter_deliveries d WHERE d.plan_id=? AND d.subscription_id=s.id)",[$payload['automation_subscription_id'],$payload['automation_nonce'],$payload['locale'],$plan['scheduled_at'],$id]);
   }
   $now=gmdate('Y-m-d H:i:s');
   foreach($rows as $row){
    $variant=isset($payload['experiment'])?\App\Marketing\Domain\NewsletterExperiment::variant($id,$row['id'],$payload['experiment']['weight_b']):'A';
    $this->db->insert('newsletter_deliveries',['variant'=>$variant,'id'=>Uuid::uuid4()->toString(),'plan_id'=>$id,'subscription_id'=>$row['id'],'consent_nonce'=>$row['token_nonce'],'status'=>'prepared','attempts'=>0,'next_attempt_at'=>$now,'created_at'=>$now]);
   }
   if(count($rows)<$limit)$this->db->update('newsletter_mail_plans',['status'=>'prepared'],['id'=>$id]);
   return count($rows);
  });
 }
 public function summary(string $id):array {
  $id=Campaign::uuid($id);
  return ['items'=>$this->db->fetchAllAssociative('SELECT status,COUNT(*) AS total FROM newsletter_deliveries WHERE plan_id=? GROUP BY status',[$id]),'variants'=>$this->db->fetchAllAssociative('SELECT variant,status,COUNT(*) AS total FROM newsletter_deliveries WHERE plan_id=? GROUP BY variant,status ORDER BY variant,status',[$id]),'links'=>$this->db->fetchAllAssociative('SELECT variant,block_index,destination,requests FROM newsletter_campaign_links WHERE plan_id=? ORDER BY requests DESC,variant,block_index',[$id]),'tracked_sent'=>$this->db->fetchAllAssociative("SELECT variant,COUNT(*) AS total FROM newsletter_deliveries WHERE plan_id=? AND status='sent' AND tracking_mode=1 GROUP BY variant",[$id])];
 }
 public function cancel(string $id):void {
  $id=Campaign::uuid($id);
  $this->db->transactional(function()use($id):void{
   $this->db->executeStatement("UPDATE newsletter_mail_plans SET status='cancelled' WHERE id=? AND status IN ('draft','approved','prepared')",[$id]);
   $this->db->executeStatement("UPDATE newsletter_deliveries SET status='cancelled' WHERE plan_id=? AND status='prepared'",[$id]);
  });
 }
}
