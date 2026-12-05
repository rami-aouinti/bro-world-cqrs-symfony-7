<?php
declare(strict_types=1);
namespace App\Inventory\Infrastructure;
use App\Shared\Contract\Enterprise\StockAdjustmentRequested;
use App\Inventory\Domain\Repository\StockRepository;
use App\Inventory\Domain\Exception\StockConflict;
use Broadway\Repository\AggregateNotFoundException;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'inventory_integration_adjustments')]
final readonly class ExternalStockConsumer
{
    public function __construct(private Connection $db,private StockRepository $stocks){}
    public function __invoke(StockAdjustmentRequested $e):void
    {
        if(!Uuid::isValid($e->eventId)||!Uuid::isValid($e->connectionId)||!Uuid::isValid($e->productId)||!preg_match('/^[a-f0-9]{32}$/D',$e->externalId)||$e->expectedVersion<0||$e->expectedOnHand<0||$e->expectedOnHand>1000000000||$e->newOnHand<0||$e->newOnHand>1000000000)throw new UnrecoverableMessageHandlingException('Invalid stock adjustment');
        $fingerprint=hash('sha256',json_encode(get_object_vars($e),JSON_THROW_ON_ERROR));
        $this->db->transactional(function()use($e,$fingerprint):void{
            $old=$this->db->fetchAssociative('SELECT fingerprint FROM inventory_adjustment_results WHERE request_id=? FOR UPDATE',[$e->eventId]);
            if($old){if(!hash_equals($old['fingerprint'],$fingerprint))throw new UnrecoverableMessageHandlingException('Conflicting request fingerprint');return;}
            $status='rejected';$reason=null;$version=null;
            $expectedId=Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:integration:'.$e->connectionId.':'.$e->externalId)->toString();
            if($expectedId!==$e->productId)$reason='identity_conflict';
            else{
                try{$stock=$this->stocks->get($e->productId);}
                catch(AggregateNotFoundException){$stock=null;$reason='stock_missing';}
                if($stock!==null){
                    $state=$stock->state();$version=$state['version'];
                    if($version!==$e->expectedVersion)$reason='version_conflict';
                    elseif($state['on_hand']!==$e->expectedOnHand)$reason='stock_conflict';
                    elseif($state['closed']||$e->newOnHand<$state['reserved'])$reason='reservation_conflict';
                    else{
                        try{$stock->adjustPhysical($e->newOnHand,$e->eventId);}
                        catch(StockConflict|\InvalidArgumentException){$reason='reservation_conflict';}
                        if($reason===null){$this->stocks->store($stock);$version=$stock->getPlayhead();$status='applied';}
                    }
                }
            }
            $this->db->insert('inventory_adjustment_results',['request_id'=>$e->eventId,'product_id'=>$e->productId,'fingerprint'=>$fingerprint,'status'=>$status,'reason'=>$reason,'result_version'=>$version,'created_at'=>gmdate('Y-m-d H:i:s')]);
        });
    }
}
