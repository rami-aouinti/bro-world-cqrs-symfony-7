<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Procurement\Domain\ReorderPolicy;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class ReorderController
{
    public function __construct(private Connection $db) {}
    #[Route('/procurement/admin/reorder-policies/{id}',methods:['PUT'])]
    public function put(string $id,Request $request): JsonResponse
    {
        try {
            $data=$request->toArray();
            if (!Uuid::isValid($id)||!is_int($data['threshold']??null)||!is_int($data['target']??null)) throw new \InvalidArgumentException('Invalid policy');
            ReorderPolicy::validate($data['threshold'],$data['target']);
            $this->db->executeStatement('INSERT INTO procurement_reorder_policy (product_id,threshold_qty,target_qty) VALUES (?,?,?) ON DUPLICATE KEY UPDATE threshold_qty=VALUES(threshold_qty),target_qty=VALUES(target_qty)',[strtolower($id),$data['threshold'],$data['target']]);
            return new JsonResponse(['product_id'=>strtolower($id),'threshold'=>$data['threshold'],'target'=>$data['target']]);
        } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException) { return new JsonResponse(['error'=>'Invalid reorder policy'],400); }
    }
    #[Route('/procurement/admin/reorder-suggestions',methods:['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page=max(1,min(1000,$request->query->getInt('page',1)));
        $rows=$this->db->fetchAllAssociative('SELECT s.product_id,s.available,s.version,p.threshold_qty,p.target_qty,p.target_qty-s.available AS suggested_quantity,s.updated_at FROM procurement_stock_signal s JOIN procurement_reorder_policy p ON p.product_id=s.product_id WHERE s.closed=0 AND s.available<=p.threshold_qty ORDER BY s.product_id LIMIT 100 OFFSET '.(($page-1)*100));
        return new JsonResponse(['items'=>$rows,'page'=>$page,'limit'=>100],200,['Cache-Control'=>'no-store']);
    }
}
