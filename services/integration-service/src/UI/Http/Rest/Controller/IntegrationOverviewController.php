<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
final readonly class IntegrationOverviewController
{
    public function __construct(private Connection $db){}
    #[Route('/integration/admin/overview',methods:['GET'])]
    public function overview():JsonResponse
    {
        return new JsonResponse([
            'connections'=>$this->db->fetchAllAssociative('SELECT connector,enabled,COUNT(*) AS total FROM integration_connections GROUP BY connector,enabled'),
            'jobs'=>$this->db->fetchAllAssociative('SELECT status,COUNT(*) AS total FROM integration_jobs GROUP BY status'),
            'imports'=>$this->db->fetchAllAssociative("SELECT COALESCE(result_status,CASE WHEN published_at IS NULL THEN 'queued' ELSE 'published' END) AS status,COUNT(*) AS total FROM integration_import_outbox GROUP BY status"),
            'webhook_pending'=>(int)$this->db->fetchOne("SELECT COUNT(*) FROM integration_webhook_receipts WHERE status='pending'"),
            'webhook_queued'=>(int)$this->db->fetchOne("SELECT COUNT(*) FROM integration_webhook_receipts WHERE status='queued'"),
            'pending_events'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM enterprise_outbox WHERE published_at IS NULL'),
            'overdue_imports'=>(int)$this->db->fetchOne("SELECT COUNT(*) FROM integration_import_outbox WHERE result_status IS NULL AND published_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 15 MINUTE)")
        ],200,['Cache-Control'=>'no-store']);
    }
}
