<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use Doctrine\DBAL\Connection;
use App\Integration\Application\Saas\TenantSyncMetrics;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
final readonly class IntegrationMetricsController
{
    public function __construct(private Connection $db,private TenantSyncMetrics $syncMetrics,private bool $syncMetricsEnabled){}
    #[Route('/internal/integration/metrics',methods:['GET'])]
    public function metrics():Response
    {
        $lines=[];
        $queries=[
            'integration_jobs'=>["SELECT status,COUNT(*) AS total FROM integration_jobs GROUP BY status",['queued','running','succeeded','failed']],
            'integration_webhook_receipts'=>["SELECT status,COUNT(*) AS total FROM integration_webhook_receipts GROUP BY status",['pending','queued']],
        ];
        foreach($queries as $metric=>[$sql,$statuses]){
            $counts=array_column($this->db->fetchAllAssociative($sql),'total','status');
            $lines[]='# TYPE '.$metric.' gauge';
            foreach($statuses as $status)$lines[]=$metric.'{status="'.$status.'"} '.(int)($counts[$status]??0);
        }
        foreach(['integration_import_outbox','integration_price_requests','integration_stock_requests'] as $table){
            $metric=$table.'_pending';
            $lines[]='# TYPE '.$metric.' gauge';
            $lines[]=$metric.' '.(int)$this->db->fetchOne('SELECT COUNT(*) FROM '.$table.' WHERE published_at IS NULL AND result_status IS NULL');
        }
        if ($this->syncMetricsEnabled) {
            $lines=array_merge($lines,$this->syncMetrics->lines());
        }
        return new Response(implode("\n",$lines)."\n",200,['Content-Type'=>'text/plain; version=0.0.4; charset=utf-8','Cache-Control'=>'no-store']);
    }
}
