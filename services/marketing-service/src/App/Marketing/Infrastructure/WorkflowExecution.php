<?php
declare(strict_types=1);
namespace App\Marketing\Infrastructure;
use App\Marketing\Domain\WelcomeWorkflow;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Psr\Log\LoggerInterface;
final readonly class WorkflowExecution{
 public function __construct(private Connection $db, private WorkflowScheduler $scheduler, private LoggerInterface $logger){}
 public static function enabled():bool{return getenv('MARKETING_WORKFLOW_EXECUTION_ENABLED')==='1';}
 public function toggle(string $id,int $version,bool $enabled):void{
  if(!Uuid::isValid($id)||$version<1)throw new \InvalidArgumentException('Invalid workflow');
  $this->db->transactional(function()use($id,$version,$enabled):void{
   $w=$this->db->fetchAssociative('SELECT * FROM marketing_workflows WHERE id=? FOR UPDATE',[$id]);
   if(!$w||(int)$w['version']!==$version)throw new \DomainException('Workflow version conflict');
   if((bool)$w['enabled']===$enabled)return;
   $snapshot=null;
   if($enabled){
    if(!self::enabled()||getenv('MARKETING_NEWSLETTER_DELIVERY_ENABLED')!=='1')throw new \DomainException('Workflow delivery disabled');
    $compiled=WelcomeWorkflow::compile(json_decode($w['graph'],true,32,JSON_THROW_ON_ERROR));
    if(isset($compiled['branch'])){
     $b=$compiled['branch'];$yes=$this->snapshot($b['yes_template_id']);$no=$b['no_template_id']===null?null:$this->snapshot($b['no_template_id']);
     if($yes['payload']['locale']!==$b['locale']||($no!==null&&$no['payload']['locale']===$b['locale']))throw new \InvalidArgumentException('Branch templates must match their respective subscriber languages');
     $snapshot=$compiled+['variants'=>array_values(array_filter([$yes,$no]))];
    }else{$snapshot=$compiled+$this->snapshot($compiled['template_id']);}
   }
   $this->db->executeStatement('UPDATE marketing_workflows SET enabled=?,activated_at='.($enabled?'UTC_TIMESTAMP(6)':'NULL').',activation_payload=?,version=version+1,updated_at=UTC_TIMESTAMP(6) WHERE id=?',[(int)$enabled,$snapshot===null?null:json_encode($snapshot,JSON_THROW_ON_ERROR),$id]);
   if(!$enabled){
    $this->db->executeStatement("UPDATE newsletter_mail_plans p JOIN marketing_workflow_runs r ON r.plan_id=p.id SET p.status='cancelled' WHERE r.workflow_id=? AND p.status IN ('draft','approved','prepared')",[$id]);
    $this->db->executeStatement("UPDATE newsletter_deliveries d JOIN marketing_workflow_runs r ON r.plan_id=d.plan_id SET d.status='cancelled' WHERE r.workflow_id=? AND d.status='prepared'",[$id]);
   }
  });
 }
 private function snapshot(string $id):array{
  $t=$this->db->fetchAssociative('SELECT * FROM newsletter_templates WHERE id=?',[$id]);
  if(!$t)throw new \InvalidArgumentException('Template not found');
  return ['template_id'=>$id,'template_version'=>(int)$t['version'],'payload'=>array_intersect_key($t,array_flip(['name','locale','subject','body']))+['blocks'=>json_decode($t['blocks']??'[]',true,32,JSON_THROW_ON_ERROR)]];
 }
 public function tick():void{
  if(!self::enabled())return;
  foreach($this->scheduler->nextBatch() as $id){
   try {
   $this->db->transactional(function()use($id):void{
    $w=$this->db->fetchAssociative('SELECT * FROM marketing_workflows WHERE id=? FOR UPDATE',[$id]);
    if(!$w||!(bool)$w['enabled'])return;
    $s=json_decode($w['activation_payload'],true,32,JSON_THROW_ON_ERROR);
    $cutoff=gmdate('Y-m-d H:i:s',time()-60*$s['delay_minutes']);
    foreach($s['variants']??[$s] as $variant){
    $rows=$this->db->fetchAllAssociative("SELECT id,token_nonce FROM newsletter_subscriptions s WHERE s.status='confirmed' AND s.locale=? AND s.token_nonce IS NOT NULL AND s.confirmed_at>? AND s.confirmed_at<=? AND NOT EXISTS (SELECT 1 FROM marketing_workflow_runs r WHERE r.workflow_id=? AND r.subscription_id=s.id) ORDER BY s.confirmed_at,s.id LIMIT 20",[$variant['payload']['locale'],$w['activated_at'],$cutoff,$id]);
    foreach($rows as $sub){
     $plan=Uuid::uuid4()->toString();$now=gmdate('Y-m-d H:i:s');$payload=$variant['payload']+['automation_subscription_id'=>$sub['id'],'automation_nonce'=>$sub['token_nonce'],'workflow_id'=>$id,'workflow_version'=>(int)$w['version']];
     $this->db->insert('newsletter_mail_plans',['id'=>$plan,'template_id'=>$variant['template_id'],'template_version'=>$variant['template_version'],'payload'=>json_encode($payload,JSON_THROW_ON_ERROR),'scheduled_at'=>$now,'status'=>'approved','created_at'=>$now]);
     $this->db->insert('marketing_workflow_runs',['workflow_id'=>$id,'workflow_version'=>(int)$w['version'],'subscription_id'=>$sub['id'],'plan_id'=>$plan,'created_at'=>$now]);
    }
    }
   });
   } catch (\Exception $error) {
    $this->logger->error('Marketing workflow execution failed', ['workflow_id'=>$id,'exception_type'=>$error::class]);
   }
   $this->scheduler->advance($id);
  }
 }
 public function stats(string $id):array{
  if(!Uuid::isValid($id))throw new \InvalidArgumentException('Invalid workflow');
  return ['plans'=>$this->db->fetchAllAssociative('SELECT p.status,COUNT(*) AS total FROM marketing_workflow_runs r JOIN newsletter_mail_plans p ON p.id=r.plan_id WHERE r.workflow_id=? GROUP BY p.status',[$id]),'deliveries'=>$this->db->fetchAllAssociative('SELECT d.status,COUNT(*) AS total FROM marketing_workflow_runs r JOIN newsletter_deliveries d ON d.plan_id=r.plan_id WHERE r.workflow_id=? GROUP BY d.status',[$id])];
 }
}
