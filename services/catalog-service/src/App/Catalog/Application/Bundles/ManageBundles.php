<?php
declare(strict_types=1);
namespace App\Catalog\Application\Bundles;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class ManageBundles {
 public function __construct(private Connection $db){}
 public function definition(string $id):array{
  $rows=$this->db->fetchAllAssociative('SELECT b.component_id AS id,b.quantity,p.name,p.status,p.currency FROM catalog_bundle_components b LEFT JOIN catalog_products p ON p.id=b.component_id WHERE b.bundle_id=? ORDER BY b.component_id',[$id]);
  return array_map(static fn($r)=>['id'=>$r['id'],'quantity'=>(int)$r['quantity'],'name'=>$r['name'],'status'=>$r['status'],'currency'=>$r['currency']],$rows);
 }
 public function save(string $id,array $input):array{
  $items=$input['components']??null;
  if(!Uuid::isValid($id)||!is_array($items)||!array_is_list($items)||count($items)>10||count($items)===1)throw new \InvalidArgumentException('Use zero or 2-10 distinct components');
  $id=strtolower($id);$clean=[];
  foreach($items as $item){
   $p=$item['id']??null;$q=$item['quantity']??null;
   if(!is_string($p)||!Uuid::isValid($p)||strtolower($p)===$id||isset($clean[strtolower($p)])||!is_int($q)||$q<1||$q>10)throw new \InvalidArgumentException('Invalid bundle component');
   $clean[strtolower($p)]=$q;
  }
  if(!$this->db->fetchOne("SELECT GET_LOCK('catalog-bundles',5)"))throw new \RuntimeException('Bundle configuration busy');
  try{return $this->db->transactional(function()use($id,$clean){
   $parent=$this->db->fetchAssociative('SELECT status,currency FROM catalog_products WHERE id=?',[$id]);
   if(!$parent||$parent['status']==='archived')throw new \InvalidArgumentException('Unknown or archived bundle');
   if($clean&&$this->db->fetchOne('SELECT bundle_id FROM catalog_bundle_components WHERE component_id=? LIMIT 1',[$id]))throw new \InvalidArgumentException('A component cannot become a bundle');
   foreach($clean as $p=>$q){
    $child=$this->db->fetchAssociative('SELECT status,currency FROM catalog_products WHERE id=?',[$p]);
    if(!$child||$child['status']!=='published'||$child['currency']!==$parent['currency']||$this->db->fetchOne('SELECT component_id FROM catalog_bundle_components WHERE bundle_id=? LIMIT 1',[$p]))throw new \InvalidArgumentException('Components must be published non-bundle products with the same currency');
   }
   $this->db->delete('catalog_bundle_components',['bundle_id'=>$id]);
   foreach($clean as $p=>$q)$this->db->insert('catalog_bundle_components',['bundle_id'=>$id,'component_id'=>$p,'quantity'=>$q]);
   return $this->definition($id);
  });}finally{$this->db->fetchOne("SELECT RELEASE_LOCK('catalog-bundles')");}
 }
 public function publicDefinition(string $id,string $currency):?array{
  return self::presentDefinition($this->definition($id),$currency);
 }
 /** @param array<string,string> $currencies Product ID to currency */
 public function publicDefinitions(array $currencies):array{
  if(!$currencies)return [];
  if(count($currencies)>10)throw new \InvalidArgumentException('Batch too large');
  $ids=array_keys($currencies);
  $in=implode(',',array_fill(0,count($ids),'?'));
  $rows=$this->db->fetchAllAssociative("SELECT b.bundle_id,b.component_id AS id,b.quantity,p.name,p.status,p.currency FROM catalog_bundle_components b LEFT JOIN catalog_products p ON p.id=b.component_id WHERE b.bundle_id IN ($in) ORDER BY b.bundle_id,b.component_id",$ids);
  $groups=[];
  foreach($rows as $row){$row['quantity']=(int)$row['quantity'];$groups[$row['bundle_id']][]=$row;}
  $result=[];
  foreach($currencies as $id=>$currency)$result[$id]=self::presentDefinition($groups[$id]??[],$currency);
  return $result;
 }
 private static function presentDefinition(array $rows,string $currency):?array{
  if(!$rows)return null;
  $available=true;$items=[];
  foreach($rows as $r){if($r['status']!=='published'||$r['currency']!==$currency){$available=false;continue;}$items[]=['id'=>$r['id'],'name'=>$r['name'],'quantity'=>$r['quantity']];}
  return ['components'=>$items,'configuration_available'=>$available];
 }
}
