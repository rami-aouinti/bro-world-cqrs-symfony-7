<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class ReturnCaseController
{
    public function __construct(private Connection $db) {}
    #[Route('/support/admin/return-cases',methods:['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page=max(1,min(1000,$request->query->getInt('page',1)));
        return new JsonResponse(['items'=>$this->db->fetchAllAssociative('SELECT return_id,order_id,status,created_at FROM support_return_cases ORDER BY created_at DESC,return_id LIMIT 100 OFFSET '.(($page-1)*100)),'page'=>$page,'limit'=>100],200,['Cache-Control'=>'no-store']);
    }
}
