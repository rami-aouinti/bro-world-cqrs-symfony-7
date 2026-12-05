<?php
declare(strict_types=1);
namespace App\Marketing\Infrastructure;
use App\Marketing\Domain\CampaignLink;
use Doctrine\DBAL\Connection;
final readonly class NewsletterClickTracking{
 public function __construct(private Connection $db){}
 public static function enabled():bool{return getenv('MARKETING_CLICK_TRACKING_ENABLED')==='1';}
 public function blocks(array $blocks,string $plan,string $variant,string $origin):array{
  foreach($blocks as $i=>&$b){
   if(($b['type']??null)!=='button'||!CampaignLink::allowed($b['url']??'',$origin))continue;
   $url=$b['url'];$id=CampaignLink::id($plan,$variant,$i,$url);
   $this->db->executeStatement('INSERT INTO newsletter_campaign_links(id,plan_id,variant,block_index,destination) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id',[$id,$plan,$variant,$i,$url]);
   $b['url']=$origin.'/api/marketing/public/newsletter/click/'.$id;
  }
  unset($b);return $blocks;
 }
 public function destination(string $id):?string{
  if(!preg_match('/^[a-f0-9]{64}$/D',$id))return null;
  $row=$this->db->fetchAssociative('SELECT destination FROM newsletter_campaign_links WHERE id=?',[$id]);
  if(!$row||!CampaignLink::allowed($row['destination'],rtrim((string)getenv('MARKETING_NEWSLETTER_ORIGIN'),'/')))return null;
  if(self::enabled())$this->db->executeStatement('UPDATE newsletter_campaign_links SET requests=requests+1 WHERE id=?',[$id]);
  return $row['destination'];
 }
}
