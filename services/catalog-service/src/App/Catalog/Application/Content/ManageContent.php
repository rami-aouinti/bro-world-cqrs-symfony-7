<?php
declare(strict_types=1);
namespace App\Catalog\Application\Content;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class ManageContent {
 public function __construct(private Connection $db){}
 private function product(string $id):void{
  if(!Uuid::isValid($id)||!$this->db->fetchOne('SELECT id FROM catalog_products WHERE id=?',[$id]))throw new \InvalidArgumentException('Unknown product');
 }
 private function str(mixed $v,int $max):string{
  if(!is_string($v)||mb_strlen($v)>$max)throw new \InvalidArgumentException('Invalid text');
  return trim($v);
 }
 public function content(string $id):array{
  $raw=$this->db->fetchOne('SELECT content FROM catalog_product_content WHERE product_id=?',[$id]);
  return $raw?json_decode($raw,true,512,JSON_THROW_ON_ERROR):[];
 }
 public function save(string $id,array $in):array{
  $this->product($id);
  $seo=$in['seo']??[];$translations=$in['translations']??[];$images=$in['images']??[];$relations=$in['relations']??[];
  if(!is_array($seo)||!is_array($translations)||!is_array($images)||!is_array($relations)||count($images)>20||count($relations)>30||count($translations)>3)throw new \InvalidArgumentException('Invalid content');
  $out=['seo'=>['title'=>$this->str($seo['title']??'',70),'description'=>$this->str($seo['description']??'',160)],'translations'=>[],'images'=>[],'relations'=>[]];
  foreach($translations as $lang=>$t){if(!in_array($lang,['de','en','fr'],true)||!is_array($t))throw new \InvalidArgumentException('Invalid translation');$out['translations'][$lang]=['name'=>$this->str($t['name']??'',255),'description'=>$this->str($t['description']??'',4000)];}
  foreach($images as $url){if(!is_string($url)||strlen($url)>1000||!filter_var($url,FILTER_VALIDATE_URL)||parse_url($url,PHP_URL_SCHEME)!=='https'||parse_url($url,PHP_URL_HOST)!=='cdn.dummyjson.com')throw new \InvalidArgumentException('Only approved CDN images accepted');$out['images'][]=$url;}
  foreach($relations as $rel){if(!is_array($rel)||!is_string($rel['id']??null)||$rel['id']===$id||!in_array($rel['type']??null,['accessory','cross-sell','up-sell'],true))throw new \InvalidArgumentException('Invalid relation');$this->product($rel['id']);$out['relations'][]=['id'=>$rel['id'],'type'=>$rel['type']];}
  $json=json_encode($out,JSON_THROW_ON_ERROR);
  $this->db->transactional(function()use($id,$json){
   $this->db->executeStatement('INSERT INTO catalog_product_content(product_id,content,updated_at) VALUES(?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE content=VALUES(content),updated_at=UTC_TIMESTAMP()',[$id,$json]);
   $this->db->insert('catalog_content_history',['id'=>Uuid::uuid4()->toString(),'product_id'=>$id,'content'=>$json,'created_at'=>(new \DateTimeImmutable('now',new \DateTimeZone('UTC')))->format('Y-m-d H:i:s.u')]);
  });return $out;
 }
 public function history(string $id):array{
  $this->product($id);$rows=$this->db->fetchAllAssociative('SELECT id,content,created_at FROM catalog_content_history WHERE product_id=? ORDER BY created_at DESC,id DESC LIMIT 50',[$id]);
  foreach($rows as &$row)$row['content']=json_decode($row['content'],true,512,JSON_THROW_ON_ERROR);return $rows;
 }
 public function suppliers(string $id):array{
  $this->product($id);return $this->db->fetchAllAssociative('SELECT p.*,s.name FROM catalog_product_suppliers p JOIN catalog_suppliers s ON s.id=p.supplier_id WHERE product_id=? ORDER BY s.name',[$id]);
 }
 public function supplier(string $id,string $supplier,array $in):array{
  $this->product($id);
  if(!Uuid::isValid($supplier)||!$this->db->fetchOne('SELECT id FROM catalog_suppliers WHERE id=?',[$supplier]))throw new \InvalidArgumentException('Unknown supplier');
  $sku=$this->str($in['supplier_sku']??null,160);$c=$in['purchase_cents']??null;$currency=$in['currency']??null;$days=$in['lead_days']??null;
  if($sku===''||!is_int($c)||$c<0||!in_array($currency,['EUR','USD','GBP'],true)||!is_int($days)||$days<0||$days>3650)throw new \InvalidArgumentException('Invalid supplier offer');
  $this->db->executeStatement('INSERT INTO catalog_product_suppliers(product_id,supplier_id,supplier_sku,purchase_cents,currency,lead_days) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE supplier_sku=VALUES(supplier_sku),purchase_cents=VALUES(purchase_cents),currency=VALUES(currency),lead_days=VALUES(lead_days)',[$id,$supplier,$sku,$c,$currency,$days]);
  return $this->suppliers($id);
 }
 public function removeSupplier(string $id,string $supplier):void{$this->product($id);$this->db->delete('catalog_product_suppliers',['product_id'=>$id,'supplier_id'=>$supplier]);}
 public function publicContent(string $id):array{
  $out=$this->content($id);$relations=[];
  foreach($out['relations']??[] as $r){$p=$this->db->fetchAssociative("SELECT id,name,cents,currency FROM catalog_products WHERE id=? AND status='published'",[$r['id']]);if($p)$relations[]=$p+['type'=>$r['type']];}
  $out['relations']=$relations;return $out;
 }
}
