<?php
declare(strict_types=1);
namespace App\Catalog\Application\Variants;
use App\Catalog\Domain\VariantRules;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Catalog\Domain\ValueObject\{Money,Sku,ProductDescription,ProductStatus};
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class ManageVariants {
 public function __construct(private Connection $db,private ProductRepositoryInterface $products){}
 public function definitions():array {
  return ['groups'=>$this->db->fetchAllAssociative('SELECT * FROM catalog_attribute_groups ORDER BY name'),'attributes'=>$this->db->fetchAllAssociative('SELECT * FROM catalog_attributes ORDER BY name'),'options'=>$this->db->fetchAllAssociative('SELECT * FROM catalog_attribute_options ORDER BY label')];
 }
 public function createDefinition(string $type,array $input):array {
  $id=Uuid::uuid4()->toString();
  switch($type){
   case 'groups': $table='catalog_attribute_groups';$row=['code'=>VariantRules::code($input['code']??null),'name'=>VariantRules::text($input['name']??null)];break;
   case 'attributes': $table='catalog_attributes';$group=$input['group_id']??null;if(!is_string($group)||!$this->db->fetchOne('SELECT id FROM catalog_attribute_groups WHERE id=?',[$group]))throw new \InvalidArgumentException('Unknown group');$row=['group_id'=>$group,'code'=>VariantRules::code($input['code']??null),'name'=>VariantRules::text($input['name']??null)];break;
   case 'options': $table='catalog_attribute_options';$attribute=$input['attribute_id']??null;if(!is_string($attribute)||!$this->db->fetchOne('SELECT id FROM catalog_attributes WHERE id=?',[$attribute]))throw new \InvalidArgumentException('Unknown attribute');$row=['attribute_id'=>$attribute,'label'=>VariantRules::text($input['label']??null)];break;
   default:throw new \InvalidArgumentException('Unknown definition');
  }
  try{$this->db->insert($table,['id'=>$id]+$row);}catch(\Doctrine\DBAL\Exception\UniqueConstraintViolationException){throw new \InvalidArgumentException('Definition already exists');}
  return ['id'=>$id]+$row;
 }
 private function options(array $ids):array {
  if(count($ids)>20)throw new \InvalidArgumentException('Too many options');$out=[];
  foreach($ids as $id){if(!is_string($id)||!Uuid::isValid($id))throw new \InvalidArgumentException('Invalid option');$row=$this->db->fetchAssociative('SELECT id,attribute_id,label FROM catalog_attribute_options WHERE id=?',[$id]);if(!$row||isset($out[$row['attribute_id']]))throw new \InvalidArgumentException('Choose one option per attribute');$out[$row['attribute_id']]=$row;}
  ksort($out);return $out;
 }
 public function attributes(string $id):array{
  return $this->db->fetchAllAssociative('SELECT a.id AS attribute_id,a.name,a.code,o.id AS option_id,o.label FROM catalog_product_attribute_options p JOIN catalog_attributes a ON a.id=p.attribute_id JOIN catalog_attribute_options o ON o.id=p.option_id WHERE p.product_id=? ORDER BY a.name',[$id]);
 }
 public function assign(string $id,array $ids):array{
  if(!Uuid::isValid($id))throw new \InvalidArgumentException('Invalid product');
  $this->products->get($id);$options=$this->options($ids);
  if(!$this->db->fetchOne('SELECT GET_LOCK(?,5)',['variant:'.$id]))throw new \RuntimeException('Product busy');
  try{return $this->db->transactional(function()use($id,$options){
   if($this->db->fetchOne('SELECT product_id FROM catalog_variants WHERE product_id=?',[$id]))throw new \InvalidArgumentException('Variant combinations are immutable');
   $this->db->delete('catalog_product_attribute_options',['product_id'=>$id]);$this->writeOptions($id,$options);return $this->attributes($id);
  });}finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',['variant:'.$id]);}
 }
 public function addExternalAttributes(string $id,array $values):array{
  if(!Uuid::isValid($id)||!array_is_list($values)||count($values)>20)throw new \InvalidArgumentException('Invalid attribute values');
  $this->products->get($id);
  if(!$this->db->fetchOne('SELECT GET_LOCK(?,5)',['variant:'.$id]))throw new \RuntimeException('Product busy');
  try{return $this->db->transactional(function()use($id,$values){
   if($this->db->fetchOne('SELECT product_id FROM catalog_variants WHERE product_id=?',[$id]))throw new \InvalidArgumentException('Variant combinations are immutable');
   $current=[];foreach($this->attributes($id) as $row)$current[$row['attribute_id']]=$row['option_id'];
   $added=[];
   foreach($values as $value){
    if(!is_string($value)||!str_contains($value,'='))throw new \InvalidArgumentException('Expected code=label');
    [$code,$label]=explode('=',$value,2);$code=VariantRules::code($code);$label=VariantRules::text($label);
    $matches=$this->db->fetchAllAssociative('SELECT a.id AS attribute_id,o.id AS option_id FROM catalog_attributes a JOIN catalog_attribute_options o ON o.attribute_id=a.id WHERE a.code=? AND o.label=?',[$code,$label]);
    if(count($matches)!==1)throw new \InvalidArgumentException('Unmapped or ambiguous attribute option');
    $a=$matches[0]['attribute_id'];$o=$matches[0]['option_id'];
    if(isset($current[$a])&&$current[$a]!==$o)throw new \DomainException('Existing attribute conflicts with external value');
    if(!isset($current[$a])){$added[$a]=$o;$current[$a]=$o;}
   }
   if(count($current)>20)throw new \InvalidArgumentException('Too many attributes');
   foreach($added as $a=>$o)$this->db->insert('catalog_product_attribute_options',['product_id'=>$id,'attribute_id'=>$a,'option_id'=>$o]);
   return $this->attributes($id);
  });}finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',['variant:'.$id]);}
 }
 private function writeOptions(string $id,array $options):void{foreach($options as $a=>$o)$this->db->insert('catalog_product_attribute_options',['product_id'=>$id,'attribute_id'=>$a,'option_id'=>$o['id']]);}
 public function create(string $parent,array $input):array{
  if(!Uuid::isValid($parent))throw new \InvalidArgumentException('Invalid parent');
  $ids=$input['option_ids']??null;$cents=$input['cents']??null;$sku=$input['sku']??null;$name=$input['name']??null;$description=$input['description']??null;$image=$input['image_url']??null;
  if(!is_array($ids)||!is_int($cents)||!is_string($sku)||!is_string($name)||!is_string($description)||($image!==null&&(!is_string($image)||strlen($image)>1000||!filter_var($image,FILTER_VALIDATE_URL)||parse_url($image,PHP_URL_SCHEME)!=='https')))throw new \InvalidArgumentException('Invalid variant');
  $options=$this->options($ids);$hash=VariantRules::combination(array_column($options,'id'));$sku=new Sku($sku);$desc=new ProductDescription($description);
  if(!$this->db->fetchOne('SELECT GET_LOCK(?,5)',['variant:'.$parent]))throw new \RuntimeException('Parent busy');
  try{return $this->db->transactional(function()use($parent,$options,$hash,$sku,$desc,$name,$cents,$image){
   $p=$this->products->get($parent);if($p->status()===ProductStatus::Archived||$this->db->fetchOne('SELECT product_id FROM catalog_variants WHERE product_id=?',[$parent]))throw new \InvalidArgumentException('Invalid variant parent');
   if($this->db->fetchOne('SELECT product_id FROM catalog_variants WHERE parent_id=? AND combination_hash=?',[$parent,$hash]))throw new \InvalidArgumentException('Combination already exists');
   if($this->db->fetchOne('SELECT id FROM catalog_products WHERE sku=?',[$sku->value]))throw new \InvalidArgumentException('SKU already exists');
   $id=Uuid::uuid4()->toString();$v=Product::create($id,$name,new Money($cents,$p->price()->currency),false);$v->changeDetails($sku,$desc);
   try{$this->db->insert('catalog_variants',['product_id'=>$id,'parent_id'=>$parent,'combination_hash'=>$hash,'sku'=>$sku->value,'image_url'=>$image]);}catch(\Doctrine\DBAL\Exception\UniqueConstraintViolationException){throw new \InvalidArgumentException('Variant already exists');}
   $this->writeOptions($id,$options);
   $this->db->executeStatement('INSERT INTO catalog_product_categories(product_id,category_id) SELECT ?,category_id FROM catalog_product_categories WHERE product_id=?',[$id,$parent]);
   $this->db->executeStatement('INSERT INTO catalog_product_brands(product_id,brand_id) SELECT ?,brand_id FROM catalog_product_brands WHERE product_id=?',[$id,$parent]);
   $this->products->store($v);
   return ['id'=>$id,'parent_id'=>$parent,'status'=>'draft'];
  });}finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',['variant:'.$parent]);}
 }
 public function family(string $id,bool $public=false):array{
  $parent=$this->db->fetchOne('SELECT parent_id FROM catalog_variants WHERE product_id=?',[$id])?:$id;
  $sql="SELECT v.product_id AS id,v.parent_id,v.image_url,p.name,p.sku,p.cents,p.currency,p.status FROM catalog_variants v LEFT JOIN catalog_products p ON p.id=v.product_id WHERE v.parent_id=?";
  if($public)$sql.=" AND p.status='published'";
  $rows=$this->db->fetchAllAssociative($sql.' ORDER BY v.product_id',[$parent]);
  foreach($rows as &$row){$row['attributes']=$this->attributes($row['id']);}unset($row);
  return ['parent_id'=>$parent,'items'=>$rows];
 }
}
