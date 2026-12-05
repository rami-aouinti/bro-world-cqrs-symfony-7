<?php
declare(strict_types=1);
namespace App\Integration\Application;
use App\Shared\Contract\Enterprise\ProductImportResult;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'integration_results')]
final readonly class ImportResultConsumer
{
    public function __construct(private Connection $db){}
    public function __invoke(ProductImportResult $event):void
    {
        if(!Uuid::isValid($event->requestId)||!Uuid::isValid($event->connectionId)||!preg_match('/^[a-f0-9]{32}$/D',$event->externalId))throw new UnrecoverableMessageHandlingException('Invalid result identity');
        $valid=match($event->status){
            'imported'=>$event->productId!==null&&Uuid::isValid($event->productId)&&$event->reason===null,
            'rejected'=>$event->productId===null&&in_array($event->reason,['invalid_product','identity_or_sku_conflict','sku_conflict'],true),
            default=>false
        };
        if(!$valid)throw new UnrecoverableMessageHandlingException('Invalid import result');
        $this->db->transactional(function()use($event):void{
            $row=$this->db->fetchAssociative('SELECT connection_id,external_id,result_status,product_id,rejection_reason FROM integration_import_outbox WHERE event_id=? FOR UPDATE',[$event->requestId]);
            if(!$row||$row['connection_id']!==$event->connectionId||$row['external_id']!==$event->externalId)throw new UnrecoverableMessageHandlingException('Unknown or mismatched import request');
            if($row['result_status']!==null){
                if($row['result_status']!==$event->status||$row['product_id']!==$event->productId||$row['rejection_reason']!==$event->reason)throw new UnrecoverableMessageHandlingException('Conflicting import result');
                return;
            }
            $this->db->executeStatement('UPDATE integration_import_outbox SET result_status=?,product_id=?,rejection_reason=?,confirmed_at=UTC_TIMESTAMP() WHERE event_id=?',[$event->status,$event->productId,$event->reason,$event->requestId]);
        });
    }
}
