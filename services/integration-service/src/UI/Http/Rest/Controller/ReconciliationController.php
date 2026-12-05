<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class ReconciliationController
{
    public function __construct(private Connection $db){}
    #[Route('/integration/admin/reconciliation',methods:['GET'])]
    public function list(Request $request):JsonResponse
    {
        $page=max(1,min(100000,$request->query->getInt('page',1)));
        $offset=($page-1)*50;
        $rows=$this->db->fetchAllAssociative("SELECT event_id,connection_id,external_id,created_at,published_at,TIMESTAMPDIFF(SECOND,published_at,UTC_TIMESTAMP()) AS age_seconds FROM integration_import_outbox WHERE result_status IS NULL AND published_at IS NOT NULL AND published_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 15 MINUTE) ORDER BY published_at,event_id LIMIT 50 OFFSET $offset");
        return new JsonResponse(['page'=>$page,'items'=>$rows,'status'=>'confirmation_overdue','threshold_seconds'=>900],200,['Cache-Control'=>'no-store']);
    }
}
