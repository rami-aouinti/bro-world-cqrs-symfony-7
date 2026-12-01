<?php
declare(strict_types=1);
namespace App\Catalog\Application\Pricing;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class ManageTiers {
 public function __construct(private Connection $db){}
 public function list(string $id):array{
  return array_map(static fn($r)=>['min_quantity'=>(int)$r['min_quantity'],'cents'=>(int)$r['cents']],$this->db->fetchAllAssociative('SELECT min_quantity,cents FROM catalog_price_tiers WHERE product_id=? ORDER BY min_quantity',[$id]));
 }
 public function save(string $id,array $in):array{
  $tiers=$in['tiers']??null;
  if(!Uuid::isValid($id)||!is_array($tiers)||!array_is_list($tiers)||count($tiers)>10)throw new \InvalidArgumentException('Invalid tiers');
  return $this->db->transactional(function()use($id,$tiers){
   $base=$this->db->fetchOne('SELECT cents FROM catalog_products WHERE id=? FOR UPDATE',[$id]);
   if($base===false)throw new \InvalidArgumentException('Unknown product');
   $clean=[];
   foreach($tiers as $t){$q=$t['min_quantity']??null;$c=$t['cents']??null;if(!is_int($q)||$q<2||$q>99||isset($clean[$q])||!is_int($c)||$c<1||$c>=(int)$base)throw new \InvalidArgumentException('Invalid tier quantity or unit price');$clean[$q]=$c;}
   ksort($clean);$previous=(int)$base;foreach($clean as $c){if($c>=$previous)throw new \InvalidArgumentException('Unit prices must decrease with quantity');$previous=$c;}
   $this->db->delete('catalog_price_tiers',['product_id'=>$id]);
   foreach($clean as $q=>$c)$this->db->insert('catalog_price_tiers',['product_id'=>$id,'min_quantity'=>$q,'cents'=>$c]);
   return $this->list($id);
  });
 }
}
