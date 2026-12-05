<?php
declare(strict_types=1);
namespace App\Integration\Application;
use App\Shared\Contract\Enterprise\StockAdjustmentResult;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'integration_results')]
final readonly class StockSyncResultConsumer
{
    public function __construct(private Connection $db){}
    public function __invoke(StockAdjustmentResult $e):void
    {
        if(!Uuid::isValid($e->requestId)||!Uuid::isValid($e->productId)||!in_array($e->status,['applied','rejected'],true)||($e->status==='applied'&&($e->reason!==null||$e->version===null||$e->version<0))||($e->status==='rejected'&&!in_array($e->reason,['identity_conflict','version_conflict','stock_conflict','reservation_conflict','stock_missing','policy_changed'],true)))throw new UnrecoverableMessageHandlingException('Invalid stock result');
        $this->db->transactional(function()use($e):void{
            $r=$this->db->fetchAssociative('SELECT product_id,result_status,reason,result_version FROM integration_stock_requests WHERE event_id=? FOR UPDATE',[$e->requestId]);
            if(!$r||$r['product_id']!==$e->productId)throw new UnrecoverableMessageHandlingException('Unknown stock request');
            if($r['result_status']!==null){
                if($r['result_status']!==$e->status||$r['reason']!==$e->reason||($r['result_version']===null?null:(int)$r['result_version'])!==$e->version)throw new UnrecoverableMessageHandlingException('Conflicting stock result');
                return;
            }
            $this->db->executeStatement('UPDATE integration_stock_requests SET result_status=?,reason=?,result_version=?,confirmed_at=UTC_TIMESTAMP() WHERE event_id=?',[$e->status,$e->reason,$e->version,$e->requestId]);
        });
    }
}
