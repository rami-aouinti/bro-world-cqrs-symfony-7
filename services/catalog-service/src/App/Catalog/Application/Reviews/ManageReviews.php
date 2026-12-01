<?php
declare(strict_types=1);
namespace App\Catalog\Application\Reviews;
use BroWorld\Core\Security\TokenUser;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class ManageReviews {
 public function __construct(private Connection $db){}
 private function owner(TokenUser $user):string{return hash('sha256',json_encode([$user->issuer,$user->subject],JSON_THROW_ON_ERROR));}
 private function now():string{return (new \DateTimeImmutable('now',new \DateTimeZone('UTC')))->format('Y-m-d H:i:s.u');}
 private function audit(string $id,string $actor,string $action):void{
  $this->db->insert('catalog_review_audit',['id'=>Uuid::uuid4()->toString(),'review_id'=>$id,'actor_hash'=>$actor,'action'=>$action,'created_at'=>$this->now()]);
 }
 public function visible(string $id):bool{return Uuid::isValid($id)&&(bool)$this->db->fetchOne("SELECT id FROM catalog_products WHERE id=? AND status='published'",[$id]);}
 public function publicList(string $id,int $page):array{
  $page=max(1,min(500,$page));
  $summary=$this->db->fetchAssociative("SELECT COUNT(*) AS total,AVG(rating) AS average FROM catalog_reviews WHERE product_id=? AND status='approved'",[$id]);
  $items=$this->db->fetchAllAssociative("SELECT id,rating,comment,display_name,updated_at FROM catalog_reviews WHERE product_id=? AND status='approved' ORDER BY updated_at DESC,id DESC LIMIT 20 OFFSET ".(($page-1)*20),[$id]);
  return ['items'=>$items,'total'=>(int)$summary['total'],'average'=>$summary['average']===null?null:round((float)$summary['average'],2),'page'=>$page,'limit'=>20];
 }
 public function mine(string $id,TokenUser $user):?array{
  return $this->db->fetchAssociative('SELECT id,rating,comment,display_name,status,updated_at FROM catalog_reviews WHERE product_id=? AND owner_hash=?',[$id,$this->owner($user)])?:null;
 }
 public function submit(string $id,TokenUser $user,array $in):array{
  if(!$this->visible($id))throw new \InvalidArgumentException('Product not available');
  $rating=$in['rating']??null;$comment=$in['comment']??null;$name=$in['display_name']??null;
  if(!is_int($rating)||$rating<1||$rating>5||!is_string($comment)||mb_strlen(trim($comment))<10||mb_strlen($comment)>2000||!is_string($name)||trim($name)===''||mb_strlen($name)>80)throw new \InvalidArgumentException('Rating 1-5, comment 10-2000 characters and public display name required');
  $owner=$this->owner($user);
  return $this->db->transactional(function()use($id,$owner,$rating,$comment,$name,$user){
   $now=$this->now();$rid=Uuid::uuid4()->toString();
   $this->db->executeStatement("INSERT INTO catalog_reviews(id,product_id,owner_hash,rating,comment,display_name,status,created_at,updated_at) VALUES(?,?,?,?,?,?,'pending',?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating),comment=VALUES(comment),display_name=VALUES(display_name),status='pending',updated_at=VALUES(updated_at)",[$rid,$id,$owner,$rating,trim($comment),trim($name),$now,$now]);
   $row=$this->mine($id,$user);$this->audit($row['id'],$owner,'submitted');return $row;
  });
 }
 public function withdraw(string $id,TokenUser $user):void{
  $owner=$this->owner($user);
  $this->db->transactional(function()use($id,$owner){
   $row=$this->db->fetchAssociative('SELECT id,status FROM catalog_reviews WHERE product_id=? AND owner_hash=? FOR UPDATE',[$id,$owner]);
   if(!$row||$row['status']==='withdrawn')return;
   $this->db->update('catalog_reviews',['status'=>'withdrawn','updated_at'=>$this->now()],['id'=>$row['id']]);$this->audit($row['id'],$owner,'withdrawn');
  });
 }
 public function moderation(string $status,int $page):array{
  if(!in_array($status,['pending','approved','rejected','withdrawn'],true))throw new \InvalidArgumentException('Invalid status');
  $page=max(1,min(500,$page));
  return ['items'=>$this->db->fetchAllAssociative('SELECT r.id,r.product_id,r.rating,r.comment,r.display_name,r.status,r.updated_at,p.name AS product_name FROM catalog_reviews r LEFT JOIN catalog_products p ON p.id=r.product_id WHERE r.status=? ORDER BY r.updated_at DESC,r.id DESC LIMIT 20 OFFSET '.(($page-1)*20),[$status]),'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM catalog_reviews WHERE status=?',[$status]),'page'=>$page,'limit'=>20];
 }
 public function moderate(string $id,TokenUser $user,array $in):array{
  $status=$in['status']??null;$version=$in['updated_at']??null;
  if(!Uuid::isValid($id)||!in_array($status,['approved','rejected'],true)||!is_string($version))throw new \InvalidArgumentException('Invalid moderation request');
  return $this->db->transactional(function()use($id,$user,$status,$version){
   $row=$this->db->fetchAssociative('SELECT status,updated_at FROM catalog_reviews WHERE id=? FOR UPDATE',[$id]);
   if(!$row||$row['status']==='withdrawn'||$row['updated_at']!==$version)throw new \InvalidArgumentException('Review changed; refresh moderation list');
   $now=$this->now();$this->db->update('catalog_reviews',['status'=>$status,'updated_at'=>$now],['id'=>$id]);$this->audit($id,$this->owner($user),$status);
   return ['id'=>$id,'status'=>$status,'updated_at'=>$now];
  });
 }
}
