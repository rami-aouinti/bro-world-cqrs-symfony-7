<?php
declare(strict_types=1);
namespace App\Marketing\Infrastructure;
use App\Marketing\Domain\NewsletterToken;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final readonly class NewsletterDelivery {
 public function __construct(private Connection $db,private NewsletterAudience $audience,private NewsletterAutomation $automation,private WorkflowExecution $workflows,private NewsletterClickTracking $tracking,private NotificationClient $notifications,private LoggerInterface $logger = new NullLogger()){}
 public function eligible(string $id,string $recipient):bool {
  if(getenv('MARKETING_NEWSLETTER_DELIVERY_ENABLED')!=='1')throw new \RuntimeException('Delivery disabled');
  if($this->db->fetchOne('SELECT 1 FROM marketing_workflow_runs r JOIN newsletter_deliveries d ON d.plan_id=r.plan_id WHERE d.id=?',[$id])&&(!WorkflowExecution::enabled()||!$this->db->fetchOne('SELECT 1 FROM marketing_workflow_runs r JOIN newsletter_deliveries d ON d.plan_id=r.plan_id JOIN marketing_workflows w ON w.id=r.workflow_id WHERE d.id=? AND w.enabled=1 AND w.version=r.workflow_version',[$id])))return false;
  return (bool)$this->db->fetchOne("SELECT 1 FROM newsletter_deliveries d JOIN newsletter_mail_plans p ON p.id=d.plan_id JOIN newsletter_subscriptions s ON s.id=d.subscription_id WHERE d.id=? AND d.status IN ('prepared','queued','handoff_unknown') AND p.status='prepared' AND s.status='confirmed' AND s.token_nonce=d.consent_nonce AND (JSON_EXTRACT(p.payload,'$.automation_subscription_id') IS NULL OR (JSON_UNQUOTE(JSON_EXTRACT(p.payload,'$.automation_subscription_id'))=s.id AND JSON_UNQUOTE(JSON_EXTRACT(p.payload,'$.automation_nonce'))=s.token_nonce)) AND s.email=? AND s.locale=JSON_UNQUOTE(JSON_EXTRACT(p.payload,'$.locale'))",[$id,$recipient]);
 }
 /** Operator-configured test mailbox only; never selects campaign recipients. */
 public function testEmail(string $id,array $input):array {
  $id=\App\Marketing\Domain\Campaign::uuid($id);
  $recipient=$input['recipient']??null;
  $allowed=trim((string)getenv('MARKETING_NEWSLETTER_TEST_RECIPIENT'));
  if($allowed===''||!is_string($recipient)||!filter_var($recipient,FILTER_VALIDATE_EMAIL)||strcasecmp($recipient,$allowed)!==0)throw new \InvalidArgumentException('Test recipient not permitted');
  $template=\App\Marketing\Domain\Campaign::uuid($input['template_id']??null);
  $row=$this->db->fetchAssociative('SELECT subject,body,blocks,locale FROM newsletter_templates WHERE id=?',[$template]);
  if(!$row)throw new \InvalidArgumentException('Template not found');
  $subject='[TEST] '.mb_substr($row['subject'],0,173);
  $payload=['channel'=>'email','recipient'=>$allowed,'subject'=>$subject,'body'=>"TEST ONLY — no campaign or subscription created.\n\n".$row['body']];
  $blocks=json_decode($row['blocks']??'[]',true,32,JSON_THROW_ON_ERROR);
  if($blocks)$payload['html']=\App\Marketing\Domain\NewsletterBlocks::render($blocks,$row['locale'],'TEST ONLY — no campaign or subscription created.');
  return $this->notifications->request($id,'PUT',$payload,$this->notifications->headers());
 }
 public static function delay(int $attempt):int{return \App\Marketing\Domain\NewsletterRetryPolicy::delay($attempt);}
 public function run():array {
  $counts=['prepared'=>0,'processed'=>0];
  if(getenv('MARKETING_NEWSLETTER_DELIVERY_ENABLED')!=='1')return $counts;
  $secret=(string)getenv('MARKETING_NEWSLETTER_TOKEN_SECRET');$origin=rtrim((string)getenv('MARKETING_NEWSLETTER_ORIGIN'),'/');
  if(strlen($secret)<32||!preg_match('~^https://[a-zA-Z0-9.-]+(?::[0-9]+)?$~D',$origin))throw new \RuntimeException('Newsletter configuration missing');
  if(!$this->db->fetchOne("SELECT GET_LOCK('newsletter-delivery',0)"))return $counts;
  try{
   $this->automation->tick();
   $this->workflows->tick();
   foreach($this->db->fetchFirstColumn("SELECT id FROM newsletter_mail_plans WHERE status='approved' AND scheduled_at<=UTC_TIMESTAMP() ORDER BY scheduled_at LIMIT 5") as $id)$counts['prepared']+=$this->audience->prepare($id);
   $rows=$this->db->fetchAllAssociative("SELECT d.*,s.email,p.payload FROM newsletter_deliveries d JOIN newsletter_subscriptions s ON s.id=d.subscription_id JOIN newsletter_mail_plans p ON p.id=d.plan_id WHERE d.next_attempt_at<=UTC_TIMESTAMP() AND ((d.status='prepared' AND p.status='prepared') OR d.status IN ('queued','handoff_unknown')) ORDER BY d.next_attempt_at,d.id LIMIT 20");
   if($rows){
    $headers=$this->notifications->headers();
    foreach($rows as $row){
     $id=$row['id'];
     try{
      if($row['status']==='prepared'){
       if(!$this->eligible($id,$row['email'])){$this->db->update('newsletter_deliveries',['status'=>'cancelled'],['id'=>$id,'status'=>'prepared']);continue;}
       $p=\App\Marketing\Domain\NewsletterExperiment::payload(json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR),$row['variant']);
       $link=$origin.'/#newsletter-unsubscribe='.NewsletterToken::issue($row['subscription_id'],$row['consent_nonce'],'unsubscribe',$secret);
       $label=match($p['locale']){'de'=>'Abmelden','fr'=>'Se désinscrire','ar'=>'إلغاء الاشتراك',default=>'Unsubscribe'};
       $payload=['channel'=>'email','recipient'=>$row['email'],'subject'=>$p['subject'],'body'=>$p['body']."\n\n".$label.': '.$link,'newsletter_delivery_id'=>$id];
       // Existing attempted handoffs retain their original format across deployment.
       if(!empty($p['blocks'])&&((int)$row['attempts']===0||$this->db->fetchOne('SELECT 1 FROM newsletter_html_handoffs WHERE delivery_id=?',[$id]))){
        $this->db->executeStatement('INSERT IGNORE INTO newsletter_html_handoffs(delivery_id) VALUES(?)',[$id]);
        $blocks=$p['blocks'];
        // Freeze mode before first handoff; old attempted deliveries stay untracked.
        $mode=$row['tracking_mode']===null?((int)$row['attempts']===0&&NewsletterClickTracking::enabled()&&!empty(json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR)['aggregate_clicks'])?1:0):(int)$row['tracking_mode'];
        $this->db->executeStatement('UPDATE newsletter_deliveries SET tracking_mode=? WHERE id=? AND tracking_mode IS NULL',[$mode,$id]);
        if($mode===1)$blocks=$this->tracking->blocks($blocks,$row['plan_id'],$row['variant'],$origin);
        $payload['html']=\App\Marketing\Domain\NewsletterBlocks::render($blocks,$p['locale'],'',$link);
       }
       $r=$this->notifications->request($id,'PUT',$payload,$headers);
      }else{$r=$this->notifications->request($id,'GET',[],$headers);}
      $status=match($r['status']??null){'sent'=>'sent','failed'=>'failed','cancelled'=>'cancelled','queued','processing'=>'queued',default=>throw new \RuntimeException('Unknown notification status')};
      $this->db->update('newsletter_deliveries',['status'=>$status,'attempts'=>0,'next_attempt_at'=>gmdate('Y-m-d H:i:s',time()+60)],['id'=>$id,'status'=>$row['status']]);
     }catch(\Throwable $error){
      $attempt=(int)$row['attempts']+1;
      // Ambiguous handoff remains reconcilable; do not report an unverified SMTP failure.
      $status=$row['status']==='prepared'&&$attempt>=5?'handoff_unknown':$row['status'];
      $this->logger->warning('Newsletter delivery reconciliation scheduled', ['delivery_id'=>$id,'attempt'=>$attempt,'status'=>$status,'exception_type'=>$error::class]);
      $this->db->update('newsletter_deliveries',['status'=>$status,'attempts'=>$attempt,'next_attempt_at'=>gmdate('Y-m-d H:i:s',time()+self::delay($attempt))],['id'=>$id,'status'=>$row['status']]);
     }
     $counts['processed']++;
    }
   }
   $this->db->executeStatement("UPDATE newsletter_mail_plans p SET status='completed' WHERE p.status='prepared' AND NOT EXISTS (SELECT 1 FROM newsletter_deliveries d WHERE d.plan_id=p.id AND d.status IN ('prepared','queued','handoff_unknown'))");
   return $counts;
  }finally{$this->db->fetchOne("SELECT RELEASE_LOCK('newsletter-delivery')");}
 }
}
