<?php
declare(strict_types=1);
namespace App\Marketing\Infrastructure;
use App\Marketing\Domain\Campaign;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class NewsletterAutomation {
 public function __construct(private Connection $db){}
 public function list():array{
  return ['enabled'=>getenv('MARKETING_AUTOMATION_ENABLED')==='1','items'=>$this->db->fetchAllAssociative("SELECT a.*,t.name,t.locale,(SELECT COUNT(*) FROM newsletter_automation_runs r WHERE r.automation_id=a.id) AS runs FROM newsletter_automations a JOIN newsletter_templates t ON t.id=a.template_id ORDER BY a.created_at DESC LIMIT 100")];
 }
 public function create(string $id,array $data):void{
  $id=Campaign::uuid($id);$template=Campaign::uuid($data['template_id']??null);$delay=$data['delay_minutes']??null;
  if(!is_int($delay)||$delay<1||$delay>10080)throw new \InvalidArgumentException('Invalid delay');
  if(!$this->db->fetchOne('SELECT 1 FROM newsletter_templates WHERE id=?',[$template]))throw new \InvalidArgumentException('Unknown template');
  $this->db->insert('newsletter_automations',['id'=>$id,'template_id'=>$template,'delay_minutes'=>$delay,'enabled'=>0,'created_at'=>gmdate('Y-m-d H:i:s')]);
 }
 public function toggle(string $id,bool $enabled):void{
  $id=Campaign::uuid($id);
  $this->db->transactional(function()use($id,$enabled):void{
   $r=$this->db->fetchAssociative('SELECT * FROM newsletter_automations WHERE id=? FOR UPDATE',[$id]);
   if(!$r)throw new \InvalidArgumentException('Unknown automation');
   if((bool)$r['enabled']===$enabled)return;
   $this->db->update('newsletter_automations',['enabled'=>(int)$enabled,'activated_at'=>$enabled?gmdate('Y-m-d H:i:s'):null],['id'=>$id]);
   if(!$enabled){
    $this->db->executeStatement("UPDATE newsletter_mail_plans p JOIN newsletter_automation_runs r ON r.plan_id=p.id SET p.status='cancelled' WHERE r.automation_id=? AND p.status IN ('draft','approved','prepared')",[$id]);
    $this->db->executeStatement("UPDATE newsletter_deliveries d JOIN newsletter_automation_runs r ON r.plan_id=d.plan_id SET d.status='cancelled' WHERE r.automation_id=? AND d.status='prepared'",[$id]);
   }
  });
 }
 public function tick():void{
  if(getenv('MARKETING_AUTOMATION_ENABLED')!=='1')return;
  foreach($this->db->fetchFirstColumn('SELECT id FROM newsletter_automations WHERE enabled=1 ORDER BY id LIMIT 100') as $id){
   $this->db->transactional(function()use($id):void{
    $a=$this->db->fetchAssociative('SELECT * FROM newsletter_automations WHERE id=? FOR UPDATE',[$id]);
    if(!$a||!(bool)$a['enabled'])return;
    $t=$this->db->fetchAssociative('SELECT * FROM newsletter_templates WHERE id=?',[$a['template_id']]);
    if(!$t)return;
    $cutoff=gmdate('Y-m-d H:i:s',time()-60*(int)$a['delay_minutes']);
    $rows=$this->db->fetchAllAssociative("SELECT id,token_nonce FROM newsletter_subscriptions s WHERE s.status='confirmed' AND s.locale=? AND s.token_nonce IS NOT NULL AND s.confirmed_at>=? AND s.confirmed_at<=? AND NOT EXISTS (SELECT 1 FROM newsletter_automation_runs r WHERE r.automation_id=? AND r.subscription_id=s.id) ORDER BY s.confirmed_at,s.id LIMIT 20",[$t['locale'],$a['activated_at'],$cutoff,$id]);
    foreach($rows as $s){
     $plan=Uuid::uuid4()->toString();$now=gmdate('Y-m-d H:i:s');
     $payload=array_intersect_key($t,array_flip(['name','locale','subject','body']));
     $payload['blocks']=json_decode($t['blocks']??'[]',true,32,JSON_THROW_ON_ERROR);
     $payload['automation_subscription_id']=$s['id'];$payload['automation_nonce']=$s['token_nonce'];
     $this->db->insert('newsletter_mail_plans',['id'=>$plan,'template_id'=>$t['id'],'template_version'=>(int)$t['version'],'payload'=>json_encode($payload,JSON_THROW_ON_ERROR),'scheduled_at'=>$now,'status'=>'approved','created_at'=>$now]);
     $this->db->insert('newsletter_automation_runs',['automation_id'=>$id,'subscription_id'=>$s['id'],'plan_id'=>$plan,'created_at'=>$now]);
    }
   });
  }
 }
}
