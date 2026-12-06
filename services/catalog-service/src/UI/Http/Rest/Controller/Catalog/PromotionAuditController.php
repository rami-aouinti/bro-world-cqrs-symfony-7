<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class PromotionAuditController
{
    public function __construct(private Connection $db) {}
    #[Route('/catalog/pricing/{id}/audit', methods:['GET'])]
    public function list(string $id,Request $request): JsonResponse
    {
        $headers=['Cache-Control'=>'private, no-store'];
        if(!Uuid::isValid($id))return new JsonResponse(['error'=>'Invalid product ID'],400,$headers);
        if(!$this->db->fetchOne('SELECT id FROM catalog_products WHERE id=?',[$id]))return new JsonResponse(['error'=>'Product not found'],404,$headers);
        $limit=max(1,min(100,$request->query->getInt('limit',50)));
        $page=max(1,min(1000,$request->query->getInt('page',1)));
        $items=$this->db->fetchAllAssociative('SELECT * FROM catalog_promotion_audit WHERE product_id=? ORDER BY recorded_at DESC,id DESC LIMIT '.$limit.' OFFSET '.(($page-1)*$limit),[$id]);
        foreach($items as &$row){
            foreach(['before_rule','after_rule'] as $field)if($row[$field]!==null)$row[$field]=json_decode($row[$field],true,32,JSON_THROW_ON_ERROR);
            $row['before_cents']=(int)$row['before_cents'];$row['after_cents']=(int)$row['after_cents'];
        }
        unset($row);
        return new JsonResponse(['items'=>$items,'page'=>$page,'limit'=>$limit],200,$headers);
    }
}
