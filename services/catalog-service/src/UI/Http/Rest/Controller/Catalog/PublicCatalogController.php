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
    public function __construct(private Connection $db) {}
    #[Route('', methods:['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page=max(1,min(500,$request->query->getInt('page',1)));
        $limit=max(1,min(50,$request->query->getInt('limit',12)));
        $q=mb_substr(trim($request->query->getString('q')),0,100);
        $category=mb_substr(trim($request->query->getString('category')),0,100);
        $where="p.status='published'";
        $params=[];
        if($q!=='') { $where.=" AND (p.name LIKE ? OR p.sku LIKE ? OR p.description LIKE ? OR JSON_UNQUOTE(JSON_EXTRACT(f.payload,'$.brand')) LIKE ?)"; $params=array_fill(0,4,'%'.$q.'%'); }
        if($category!=='') { $where.=" AND JSON_UNQUOTE(JSON_EXTRACT(f.payload,'$.category'))=?"; $params[]=$category; }
        $total=(int)$this->db->fetchOne('SELECT COUNT(*) FROM catalog_products p LEFT JOIN catalog_feed_products f ON f.product_id=p.id WHERE '.$where,$params);
        $items=$this->db->fetchAllAssociative(self::SELECT.' WHERE '.$where.' ORDER BY p.name,p.id LIMIT '.$limit.' OFFSET '.(($page-1)*$limit),$params);
        $categories=$this->db->fetchFirstColumn("SELECT DISTINCT JSON_UNQUOTE(JSON_EXTRACT(f.payload,'$.category')) AS category FROM catalog_products p JOIN catalog_feed_products f ON f.product_id=p.id WHERE p.status='published' ORDER BY category");
        return new JsonResponse(['items'=>array_map(fn($r)=>$this->present($r,false),$items),'total'=>$total,'page'=>$page,'limit'=>$limit,'categories'=>array_values(array_filter($categories,'is_string'))]);
    }
    #[Route('/{id}', methods:['GET'])]
    public function detail(string $id): JsonResponse
    {
        if(!Uuid::isValid($id)) { return new JsonResponse(['error'=>'Product not found'],404); }
        $row=$this->db->fetchAssociative(self::SELECT." WHERE p.id=? AND p.status='published'",[$id]);
        return $row===false?new JsonResponse(['error'=>'Product not found'],404):new JsonResponse($this->present($row,true));
    }
    private function present(array $row,bool $detail): array
    {
        $raw=$row['payload']===null?[]:json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
        unset($row['payload']);
        $fields=['category','brand','thumbnail','images','rating','discountPercentage','availabilityStatus','tags'];
        if($detail) { $fields=array_merge($fields,['weight','dimensions','warrantyInformation','shippingInformation','returnPolicy','minimumOrderQuantity']); }
        foreach($fields as $key) { if(isset($raw[$key])) { $row[$key]=$raw[$key]; } }
        if($detail) {
            $row['reviews']=array_map(static fn(array $review)=>array_intersect_key($review,array_flip(['rating','comment','date','reviewerName'])),array_filter($raw['reviews']??[],'is_array'));
            $row['meta']=array_intersect_key($raw['meta']??[],array_flip(['barcode','qrCode','createdAt','updatedAt']));
            $row['sourceStock']=$raw['stock']??null;
        }
        return $row;
    }
}
