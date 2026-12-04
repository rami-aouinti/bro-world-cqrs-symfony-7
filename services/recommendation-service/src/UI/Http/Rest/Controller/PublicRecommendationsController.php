<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
final readonly class PublicRecommendationsController
{
    public function __construct(private Connection $db) {}
    #[Route('/recommendation/public/products/best-sellers',methods:['GET'], priority: 10)]
    public function bestSellers(): JsonResponse
    {
        $ids=$this->db->fetchFirstColumn('SELECT product_id FROM recommendation_product_sales ORDER BY units_sold DESC,paid_orders DESC,product_id ASC LIMIT 10');
        return new JsonResponse(['items'=>$ids],200,['Cache-Control'=>'no-store']);
    }

    #[Route('/recommendation/public/products/{id}',methods:['GET'])]
    public function related(string $id): JsonResponse
    {
        if (!Uuid::isValid($id)) return new JsonResponse(['error'=>'Invalid product'],400);
        $rows=$this->db->fetchFirstColumn('SELECT related_product_id FROM recommendation_copurchase WHERE product_id=? AND paid_orders>=2 ORDER BY paid_orders DESC,related_product_id LIMIT 8',[strtolower($id)]);
        return new JsonResponse(['items'=>$rows],200,['Cache-Control'=>'no-store']);
    }
}
