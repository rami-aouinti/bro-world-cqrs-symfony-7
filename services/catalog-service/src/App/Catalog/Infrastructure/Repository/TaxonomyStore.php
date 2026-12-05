<?php
declare(strict_types=1);
namespace App\Catalog\Infrastructure\Repository;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class TaxonomyStore {
 public function __construct(private Connection $db){}
 private function table(string $type):string{return match($type){'categories'=>'catalog_categories','brands'=>'catalog_brands',default=>throw new \InvalidArgumentException('Invalid taxonomy type')};}
 public function list(string $type,bool $public=false):array{
  return $this->db->fetchAllAssociative('SELECT * FROM '.$this->table($type).($public?' WHERE active=1':'').' ORDER BY '.($type==='categories'?'position,name,id':'name,id'));
 }
 public function page(string $type,int $page,int $limit,string $term,?bool $active,string $sort):array{
  $table=$this->table($type);
  if($page<1||$limit<1||$limit>100||$page>intdiv(10000,$limit)||mb_strlen($term)>100)throw new \InvalidArgumentException('Invalid taxonomy pagination or search');
  $order=match($sort){'name'=>'name ASC,id ASC','name_desc'=>'name DESC,id ASC','slug'=>'slug ASC,id ASC','slug_desc'=>'slug DESC,id ASC',default=>throw new \InvalidArgumentException('Invalid taxonomy sort')};
  $conditions=[];$params=[];
  if($active!==null){$conditions[]='active=?';$params[]=(int)$active;}
  if(trim($term)!==''){$pattern='%'.strtr(trim($term),['!'=>'!!','%'=>'!%','_'=>'!_']).'%';$conditions[]="(name LIKE ? ESCAPE '!' OR slug LIKE ? ESCAPE '!')";array_push($params,$pattern,$pattern);}
  $where=$conditions?' WHERE '.implode(' AND ',$conditions):'';
  $total=(int)$this->db->fetchOne('SELECT COUNT(*) FROM '.$table.$where,$params);
  $items=$this->db->fetchAllAssociative('SELECT * FROM '.$table.$where.' ORDER BY '.$order.' LIMIT '.$limit.' OFFSET '.(($page-1)*$limit),$params);
  return ['items'=>$items,'total'=>$total,'page'=>$page,'limit'=>$limit];
 }
 private function event(string $id,string $type,array $payload):void{$this->db->insert('catalog_taxonomy_events',['id'=>Uuid::uuid4()->toString(),'subject_id'=>$id,'event_type'=>$type,'payload'=>json_encode($payload,JSON_THROW_ON_ERROR),'created_at'=>(new \DateTimeImmutable('now',new \DateTimeZone('UTC')))->format('Y-m-d H:i:s.u')]);}
 public function save(string $type,?string $id,array $row):array{
  $t=$this->table($type);$new=$id===null;$id??=Uuid::uuid4()->toString();
  if(!Uuid::isValid($id))throw new \InvalidArgumentException('Invalid taxonomy ID');
  if(!$this->db->fetchOne("SELECT GET_LOCK('catalog-taxonomy',5)"))throw new \RuntimeException('Taxonomy busy');
  try{return $this->db->transactional(function()use($type,$id,$row,$t,$new){
   if(!$new&&!$this->db->fetchOne('SELECT id FROM '.$t.' WHERE id=?',[$id]))throw new \InvalidArgumentException('Taxonomy not found');
   if($this->db->fetchOne('SELECT id FROM '.$t.' WHERE slug=? AND id<>?',[$row['slug'],$id]))throw new \InvalidArgumentException('Slug already used');
   if($type==='categories'){$parent=$row['parent_id'];$seen=[$id=>true];while($parent!==null){if(isset($seen[$parent]))throw new \InvalidArgumentException('Category cycle');$seen[$parent]=true;$p=$this->db->fetchAssociative('SELECT parent_id FROM catalog_categories WHERE id=?',[$parent]);if(!$p)throw new \InvalidArgumentException('Parent category not found');$parent=$p['parent_id'];}}
   if($new)$this->db->insert($t,['id'=>$id]+$row);else $this->db->update($t,$row,['id'=>$id]);
   $this->event($id,($type==='categories'?'Category':'Brand').($new?'Created':'Updated'),$row);
   return ['id'=>$id]+$row;
  });}finally{$this->db->fetchOne("SELECT RELEASE_LOCK('catalog-taxonomy')");}
 }
 public function assignments(string $id):array{
  return ['category_ids'=>$this->db->fetchFirstColumn('SELECT category_id FROM catalog_product_categories WHERE product_id=? ORDER BY category_id',[$id]),'brand_id'=>$this->db->fetchOne('SELECT brand_id FROM catalog_product_brands WHERE product_id=?',[$id])?:null];
 }
 public function assign(string $id,array $categories,?string $brand):array{
  if(!Uuid::isValid($id)||count($categories)>100||!$this->db->fetchOne('SELECT id FROM catalog_products WHERE id=?',[$id]))throw new \InvalidArgumentException('Invalid product');
  foreach($categories as $c)if(!is_string($c)||!Uuid::isValid($c)||!$this->db->fetchOne('SELECT id FROM catalog_categories WHERE id=?',[$c]))throw new \InvalidArgumentException('Invalid category');
  if($brand!==null&&(!Uuid::isValid($brand)||!$this->db->fetchOne('SELECT id FROM catalog_brands WHERE id=?',[$brand])))throw new \InvalidArgumentException('Invalid brand');
  if(!$this->db->fetchOne('SELECT GET_LOCK(?,5)',['taxonomy:'.$id]))throw new \RuntimeException('Taxonomy busy');
  try{return $this->db->transactional(function()use($id,$categories,$brand){
   $this->db->delete('catalog_product_categories',['product_id'=>$id]);$this->db->delete('catalog_product_brands',['product_id'=>$id]);
   foreach(array_unique($categories) as $c)$this->db->insert('catalog_product_categories',['product_id'=>$id,'category_id'=>$c]);
   if($brand!==null)$this->db->insert('catalog_product_brands',['product_id'=>$id,'brand_id'=>$brand]);
   $result=$this->assignments($id);$this->event($id,'ProductTaxonomyAssigned',$result);return $result;
  });}finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',['taxonomy:'.$id]);}
 }
 public function addCategories(string $id,array $slugs):array{
  if(!Uuid::isValid($id)||!array_is_list($slugs)||count($slugs)>100)throw new \InvalidArgumentException('Invalid category codes');
  if(!$this->db->fetchOne('SELECT GET_LOCK(?,5)',['taxonomy:'.$id]))throw new \RuntimeException('Taxonomy busy');
  try{return $this->db->transactional(function()use($id,$slugs){
   if(!$this->db->fetchOne('SELECT id FROM catalog_products WHERE id=?',[$id]))throw new \InvalidArgumentException('Product projection not ready');
   $current=$this->assignments($id);$ids=$current['category_ids'];
   foreach($slugs as $slug){
    if(!is_string($slug)||strlen($slug)>160||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug))throw new \InvalidArgumentException('Invalid category code');
    $category=$this->db->fetchOne('SELECT id FROM catalog_categories WHERE slug=? AND active=1',[$slug]);
    if(!$category)throw new \InvalidArgumentException('Unmapped or inactive category');
    $ids[]=$category;
   }
   $ids=array_values(array_unique($ids));if(count($ids)>100)throw new \InvalidArgumentException('Too many categories');
   $added=array_diff($ids,$current['category_ids']);
   foreach($added as $category)$this->db->insert('catalog_product_categories',['product_id'=>$id,'category_id'=>$category]);
   $result=$this->assignments($id);if($added)$this->event($id,'ProductTaxonomyAssigned',$result);
   return $result;
  });}finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',['taxonomy:'.$id]);}
 }
 public function import(string $id,array $p):void{
  // First ingestion only; subsequent imports preserve manual assignments.
  $category=$p['category']??null;$brand=$p['brand']??null;
  if(is_string($category)&&preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$category)&&strlen($category)<=160){
   $this->db->executeStatement("INSERT INTO catalog_categories(id,slug,name,description) VALUES(?,?,?,'') ON DUPLICATE KEY UPDATE id=id",[Uuid::uuid4()->toString(),$category,$category]);
   $c=$this->db->fetchOne('SELECT id FROM catalog_categories WHERE slug=?',[$category]);
   $this->db->executeStatement('INSERT IGNORE INTO catalog_product_categories(product_id,category_id) VALUES(?,?)',[$id,$c]);
  }
  if(is_string($brand)&&trim($brand)!==''&&mb_strlen($brand)<=160){
   $slug='feed-'.substr(hash('sha256',mb_strtolower(trim($brand))),0,32);
   $this->db->executeStatement("INSERT INTO catalog_brands(id,slug,name,description) VALUES(?,?,?,'') ON DUPLICATE KEY UPDATE id=id",[Uuid::uuid4()->toString(),$slug,trim($brand)]);
   $b=$this->db->fetchOne('SELECT id FROM catalog_brands WHERE slug=?',[$slug]);
   $this->db->executeStatement('INSERT IGNORE INTO catalog_product_brands(product_id,brand_id) VALUES(?,?)',[$id,$b]);
  }
  $this->event($id,'ProductTaxonomyImported',$this->assignments($id));
 }
}
