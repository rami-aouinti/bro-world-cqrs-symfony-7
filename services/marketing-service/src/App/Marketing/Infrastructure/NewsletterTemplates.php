<?php
declare(strict_types=1);
namespace App\Marketing\Infrastructure;
use App\Marketing\Domain\{Campaign,NewsletterTemplate};
use Doctrine\DBAL\Connection;
final readonly class NewsletterTemplates {
 public function __construct(private Connection $db){}
 public function list():array{$rows=$this->db->fetchAllAssociative('SELECT * FROM newsletter_templates ORDER BY updated_at DESC,id LIMIT 100');foreach($rows as &$row)$row['blocks']=json_decode($row['blocks']??'[]',true,32,JSON_THROW_ON_ERROR);return ['items'=>$rows];}
 public function save(string $id,array $input):array{
  $id=Campaign::uuid($id);$data=NewsletterTemplate::validate($input);$version=$input['version']??null;
  if($version!==null&&(!is_int($version)||$version<1))throw new \InvalidArgumentException('Invalid version');
  return $this->db->transactional(function()use($id,$data,$version):array{
   $row=$this->db->fetchAssociative('SELECT * FROM newsletter_templates WHERE id=? FOR UPDATE',[$id]);
   if($row&&$version!==(int)$row['version'])throw new \DomainException('Version conflict');
   if(!$row&&$version!==null)throw new \DomainException('Template missing');
   $blocks=$data['blocks'];$data['blocks']=json_encode($blocks,JSON_THROW_ON_ERROR);
   $fields=$data+['version'=>$row?(int)$row['version']+1:1,'updated_at'=>gmdate('Y-m-d H:i:s')];
   if($row)$this->db->update('newsletter_templates',$fields,['id'=>$id]);else $this->db->insert('newsletter_templates',$fields+['id'=>$id]);
   $fields['blocks']=$blocks;return $fields+['id'=>$id];
  });
 }
 public function plans():array{
  $rows=$this->db->fetchAllAssociative('SELECT * FROM newsletter_mail_plans ORDER BY scheduled_at DESC,id LIMIT 100');
  foreach($rows as &$row){$row['payload']=json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR);$row['automated']=isset($row['payload']['automation_subscription_id']);unset($row['payload']['automation_subscription_id'],$row['payload']['automation_nonce']);}
  return ['items'=>$rows];
 }
 public function plan(string $id,array $input):array{
  $id=Campaign::uuid($id);$template=Campaign::uuid($input['template_id']??null);$scheduled=NewsletterTemplate::schedule($input['scheduled_at']??null);$segment=\App\Marketing\Domain\NewsletterSegment::validate($input['segment']??'all');
  $alternate=isset($input['variant_b_template_id'])?Campaign::uuid($input['variant_b_template_id']):null;
  $weight=$alternate===null?null:\App\Marketing\Domain\NewsletterExperiment::weight($input['variant_b_percent']??50);
  if($alternate===$template||($alternate===null&&isset($input['variant_b_percent'])))throw new \InvalidArgumentException('Invalid experiment');
  $clicks=$input['aggregate_clicks']??false;if(!is_bool($clicks))throw new \InvalidArgumentException('Invalid click option');
  return $this->db->transactional(function()use($id,$template,$scheduled,$segment,$alternate,$weight,$clicks):array{
   $row=$this->db->fetchAssociative('SELECT * FROM newsletter_templates WHERE id=? FOR UPDATE',[$template]);
   if(!$row)throw new \InvalidArgumentException('Template not found');
   $old=$this->db->fetchAssociative('SELECT * FROM newsletter_mail_plans WHERE id=? FOR UPDATE',[$id]);
   if($old){$previous=json_decode($old['payload'],true,32,JSON_THROW_ON_ERROR);if(isset($previous['automation_subscription_id'])||($previous['segment']??'all')!==$segment||($previous['aggregate_clicks']??false)!==$clicks||($previous['experiment']['variant_b_id']??null)!==$alternate||($previous['experiment']['weight_b']??null)!==$weight||$old['template_id']!==$template||$old['scheduled_at']!==$scheduled)throw new \DomainException('Plan conflict');return $old;}
   $payload=array_intersect_key($row,array_flip(['name','locale','subject','body']));$payload['blocks']=json_decode($row['blocks']??'[]',true,32,JSON_THROW_ON_ERROR);$payload['segment']=$segment;$payload['aggregate_clicks']=$clicks;
   if($alternate!==null){
    $b=$this->db->fetchAssociative('SELECT * FROM newsletter_templates WHERE id=?',[$alternate]);
    if(!$b||$b['locale']!==$row['locale'])throw new \InvalidArgumentException('Variant B must have the same language');
    $snapshot=array_intersect_key($b,array_flip(['name','locale','subject','body']));$snapshot['blocks']=json_decode($b['blocks']??'[]',true,32,JSON_THROW_ON_ERROR);
    $payload['experiment']=['variant_b_id'=>$alternate,'variant_b_version'=>(int)$b['version'],'weight_b'=>$weight,'variant_b'=>$snapshot];
   }
   $fields=['id'=>$id,'template_id'=>$template,'template_version'=>(int)$row['version'],'payload'=>json_encode($payload,JSON_THROW_ON_ERROR),'scheduled_at'=>$scheduled,'status'=>'draft','created_at'=>gmdate('Y-m-d H:i:s')];
   $this->db->insert('newsletter_mail_plans',$fields);
   return $fields;
  });
 }
 public function cancel(string $id):void{
  $id=Campaign::uuid($id);$this->db->executeStatement("UPDATE newsletter_mail_plans SET status='cancelled' WHERE id=? AND status='draft'",[$id]);
 }
}
