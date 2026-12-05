<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class ImportStatusController
{
    public function __construct(private Connection $db){}
    #[Route('/integration/admin/imports',methods:['GET'])]
    public function list(Request $request):JsonResponse
    {
        $page=max(1,min(100000,$request->query->getInt('page',1)));
        $offset=($page-1)*50;
        $rows=$this->db->fetchAllAssociative("SELECT event_id,connection_id,external_id,created_at,published_at,confirmed_at,product_id,rejection_reason,COALESCE(result_status,CASE WHEN published_at IS NULL THEN 'queued' ELSE 'published' END) AS status FROM integration_import_outbox ORDER BY created_at DESC,event_id DESC LIMIT 50 OFFSET $offset");
        return new JsonResponse(['page'=>$page,'items'=>$rows],200,['Cache-Control'=>'no-store']);
    }
}
