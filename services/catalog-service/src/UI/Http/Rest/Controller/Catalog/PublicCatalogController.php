<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Ramsey\Uuid\Uuid;
#[Route('/catalog/public/products')]
final readonly class PublicCatalogController
{
    private const SELECT='SELECT p.id,p.name,p.cents,p.currency,p.sku,p.description,f.payload FROM catalog_products p LEFT JOIN catalog_feed_products f ON f.product_id=p.id';
    public function __construct(private Connection $db,private \App\Catalog\Application\Variants\ManageVariants $variants,private \App\Catalog\Application\Content\ManageContent $content,private \App\Catalog\Application\Pricing\ManagePricing $pricing) {}
    #[Route('', methods:['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page=max(1,min(500,$request->query->getInt('page',1)));
        $limit=max(1,min(50,$request->query->getInt('limit',12)));
        $q=mb_substr(trim($request->query->getString('q')),0,100);
        $category=mb_substr(trim($request->query->getString('category')),0,160);
        $brand=mb_substr(trim($request->query->getString('brand')),0,160);
        $where="p.status='published'";
        $params=[];
        if($q!=='') { $where.=" AND (p.name LIKE ? OR p.sku LIKE ? OR p.description LIKE ? OR EXISTS (SELECT 1 FROM catalog_product_brands pb JOIN catalog_brands b ON b.id=pb.brand_id WHERE pb.product_id=p.id AND b.active=1 AND b.name LIKE ?))"; $params=array_fill(0,4,'%'.$q.'%'); }
        if($category!=='') { $where.=" AND EXISTS (SELECT 1 FROM catalog_product_categories pc JOIN catalog_categories c ON c.id=pc.category_id WHERE pc.product_id=p.id AND c.active=1 AND c.slug=?)"; $params[]=$category; }
        if($brand!=='') { $where.=" AND EXISTS (SELECT 1 FROM catalog_product_brands pb JOIN catalog_brands b ON b.id=pb.brand_id WHERE pb.product_id=p.id AND b.active=1 AND b.slug=?)"; $params[]=$brand; }
        $total=(int)$this->db->fetchOne('SELECT COUNT(*) FROM catalog_products p LEFT JOIN catalog_feed_products f ON f.product_id=p.id WHERE '.$where,$params);
        $items=$this->db->fetchAllAssociative(self::SELECT.' WHERE '.$where.' ORDER BY p.name,p.id LIMIT '.$limit.' OFFSET '.(($page-1)*$limit),$params);
        $categories=$this->db->fetchFirstColumn("SELECT slug FROM catalog_categories WHERE active=1 ORDER BY position,name");
        $now=gmdate('Y-m-d H:i:s');
        return new JsonResponse(['items'=>array_map(fn($r)=>$this->present($r,false,$now),$items),'total'=>$total,'page'=>$page,'limit'=>$limit,'categories'=>array_values(array_filter($categories,'is_string'))]);
    }
    #[Route('/{id}', methods:['GET'])]
    public function detail(string $id): JsonResponse
    {
        if(!Uuid::isValid($id)) { return new JsonResponse(['error'=>'Product not found'],404); }
        $row=$this->db->fetchAssociative(self::SELECT." WHERE p.id=? AND p.status='published'",[$id]);
        return $row===false?new JsonResponse(['error'=>'Product not found'],404):new JsonResponse($this->present($row,true,gmdate('Y-m-d H:i:s')));
    }
    private function present(array $row,bool $detail,string $now): array
    {
        $raw=$row['payload']===null?[]:json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
        unset($row['payload']);
        $fields=['category','brand','thumbnail','images','rating','discountPercentage','availabilityStatus','tags'];
        if($detail) { $fields=array_merge($fields,['weight','dimensions','warrantyInformation','shippingInformation','returnPolicy','minimumOrderQuantity']); }
        foreach($fields as $key) { if(isset($raw[$key])) { $row[$key]=$raw[$key]; } }
        $row['categories']=$this->db->fetchAllAssociative('SELECT c.id,c.slug,c.name FROM catalog_product_categories pc JOIN catalog_categories c ON c.id=pc.category_id WHERE pc.product_id=? AND c.active=1 ORDER BY c.position,c.name',[$row['id']]);
        $brand=$this->db->fetchAssociative('SELECT b.id,b.slug,b.name FROM catalog_product_brands pb JOIN catalog_brands b ON b.id=pb.brand_id WHERE pb.product_id=? AND b.active=1',[$row['id']]);
        $row['category']=$row['categories'][0]['name']??null;
        $row['brand']=$brand['name']??null;
        $row['brand_details']=$brand?:null;
        $variant=$this->db->fetchAssociative('SELECT parent_id,image_url FROM catalog_variants WHERE product_id=?',[$row['id']]);
        if($variant){$row['parent_id']=$variant['parent_id'];if($variant['image_url']){$row['thumbnail']=$variant['image_url'];$row['images']=[$variant['image_url']];}}
        $content=$this->content->publicContent($row['id']);
        if(!empty($content['images'])){$row['images']=$content['images'];$row['thumbnail']=$content['images'][0];}
        if($detail) {
            $content['relations']=array_map(fn($p)=>$this->pricing->effective($p,$now),$content['relations']);
            $row['content']=$content;
            $row['attributes']=$this->variants->attributes($row['id']);
            $row['variants']=$this->variants->family($row['id'],true);
            $row['variants']['items']=array_map(fn($p)=>$this->pricing->effective($p,$now),$row['variants']['items']);
            $row['reviews']=array_map(static fn(array $review)=>array_intersect_key($review,array_flip(['rating','comment','date','reviewerName'])),array_filter($raw['reviews']??[],'is_array'));
            $row['meta']=array_intersect_key($raw['meta']??[],array_flip(['barcode','qrCode','createdAt','updatedAt']));
            $row['sourceStock']=$raw['stock']??null;
        }
        return $this->pricing->effective($row,$now);
    }
}
