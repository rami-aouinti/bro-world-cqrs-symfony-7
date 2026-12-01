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
    public function __construct(private Connection $db) {}
    #[Route('', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page=max(1,min(500,$request->query->getInt('page',1)));
        $limit=max(1,min(50,$request->query->getInt('limit',12)));
        $q=mb_substr(trim($request->query->getString('q')),0,100);
        $where="status = 'published'";
        $params=[];
        if ($q !== '') {
            $where.=" AND (name LIKE ? OR sku LIKE ? OR description LIKE ?)";
            $params=array_fill(0,3,'%'.$q.'%');
        }
        $total=(int)$this->db->fetchOne('SELECT COUNT(*) FROM catalog_products WHERE '.$where,$params);
        $items=$this->db->fetchAllAssociative('SELECT id,name,cents,currency,sku,description FROM catalog_products WHERE '.$where.' ORDER BY name,id LIMIT '.$limit.' OFFSET '.(($page-1)*$limit),$params);
        return new JsonResponse(['items'=>$items,'total'=>$total,'page'=>$page,'limit'=>$limit]);
    }
    #[Route('/{id}', methods: ['GET'])]
    public function detail(string $id): JsonResponse
    {
        if (!Uuid::isValid($id)) { return new JsonResponse(['error'=>'Product not found'],404); }
        $row=$this->db->fetchAssociative("SELECT id,name,cents,currency,sku,description FROM catalog_products WHERE id=? AND status='published'",[$id]);
        return $row === false ? new JsonResponse(['error'=>'Product not found'],404) : new JsonResponse($row);
    }
}
