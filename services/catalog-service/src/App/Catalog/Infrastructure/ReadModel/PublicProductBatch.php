<?php
declare(strict_types=1);
namespace App\Catalog\Infrastructure\ReadModel;
use Doctrine\DBAL\Connection;
final readonly class PublicProductBatch {
 public function __construct(private Connection $db){}
 /** Hydrate at most one bounded page. Each enrichment query runs once per page. */
 public function load(array $ids,string $now):array{
  if(!$ids)return [];
  $ids=array_values(array_unique($ids));if(count($ids)>50)throw new \InvalidArgumentException('Page too large');
  $in=implode(',',array_fill(0,count($ids),'?'));
  $out=array_fill_keys($ids,[]);
  $queries=[
   'categories'=>"SELECT pc.product_id,c.id,c.slug,c.name FROM catalog_product_categories pc JOIN catalog_categories c ON c.id=pc.category_id WHERE c.active=1 AND pc.product_id IN ($in) ORDER BY c.position,c.name",
   'brands'=>"SELECT pb.product_id,b.id,b.slug,b.name FROM catalog_product_brands pb JOIN catalog_brands b ON b.id=pb.brand_id WHERE b.active=1 AND pb.product_id IN ($in)",
   'variants'=>"SELECT product_id,parent_id,image_url FROM catalog_variants WHERE product_id IN ($in)",
   'content'=>"SELECT product_id,content FROM catalog_product_content WHERE product_id IN ($in)",
   'media'=>"SELECT product_id,id FROM catalog_media WHERE status='ready' AND product_id IN ($in) ORDER BY position,id",
   'responsive'=>"SELECT m.product_id,m.id,m.alt_text,v.size_name,v.width,v.height FROM catalog_media m JOIN catalog_media_variants v ON v.media_id=m.id WHERE m.status='ready' AND m.processing_status='ready' AND m.product_id IN ($in) ORDER BY v.width,v.height",
   'tiers'=>"SELECT product_id,min_quantity,cents FROM catalog_price_tiers WHERE product_id IN ($in) ORDER BY min_quantity",
   'promotions'=>"SELECT product_id,id,name,kind,amount,ends_at,currency FROM catalog_promotions WHERE product_id IN ($in) AND active=1 AND starts_at<=? AND ends_at>? ORDER BY id",
  ];
  foreach($queries as $group=>$sql){
   foreach($this->db->fetchAllAssociative($sql,$group==='promotions'?[...$ids,$now,$now]:$ids) as $row){
    $id=$row['product_id'];unset($row['product_id']);$out[$id][$group][]=$row;
   }
  }
  return $out;
 }
}
