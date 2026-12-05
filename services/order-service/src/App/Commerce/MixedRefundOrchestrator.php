<?php
declare(strict_types=1);
namespace App\Commerce;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

/** Internal workflow; not exposed until refund integration tests pass. */
final readonly class MixedRefundOrchestrator
{
    public function __construct(private Connection $db,private MixedRefundLedger $ledger,private StripeGiftCardProvider $stripe,private PayPalGiftCardProvider $paypal){}
    public function refund(string $orderId,string $operationId,int $cents):array
    {
        if(getenv('ORDER_EXTERNAL_REFUND_ENABLED')!=='1')throw new \DomainException('External refunds disabled');
        if(!Uuid::isValid($orderId)||!Uuid::isValid($operationId)||$cents<1)throw new \InvalidArgumentException('Invalid refund');
        $orderId=strtolower($orderId);$operationId=strtolower($operationId);
        $lock='mixed-refund:'.$orderId;
        if(!(int)$this->db->fetchOne('SELECT GET_LOCK(?,0)',[$lock]))throw new \RuntimeException('Refund busy; retry same operation');
        try{
            $row=$this->ledger->reserve($orderId,$operationId,$cents);
            if($row['status']==='completed')return $this->result($row);
            if($row['status']==='review')throw new \DomainException('Refund requires manual review');
            $provider=$row['provider'];
            $adapter=match($provider){'stripe'=>$this->stripe,'paypal'=>$this->paypal,default=>throw new \DomainException('Unsupported refund provider')};
            $external=(int)$row['external_cents'];
            if($external>0&&$row['status']!=='external_confirmed'){
                $session=$this->db->fetchAssociative('SELECT s.provider_reference,s.provider,t.external_cents FROM order_external_payment_sessions s JOIN order_tender_allocations t ON t.order_id=s.order_id WHERE s.order_id=?',[$orderId]);
                if(!$session||!$session['provider_reference']||$session['provider']!==$provider)throw new \DomainException('Payment evidence unavailable');
                $reference=$row['provider_reference']??null;
                // Provider idempotency keys have a limited retention period. Never
                // repeat an unbound POST beyond our conservative retry horizon.
                if($reference===null&&strtotime($row['created_at'].' UTC')<time()-($provider==='paypal'?5:20)*3600){
                    $this->save($operationId,['status'=>'review']);
                    throw new \DomainException('Unbound refund requires manual reconciliation');
                }
                $this->save($operationId,['status'=>'external_pending']);
                $result=$adapter->refundOrder($session['provider_reference'],$orderId,(int)$session['external_cents'],$external,$operationId,$reference);
                if($result['status']==='succeeded'&&$result['refunded_cents']!==$external)throw new \DomainException('External refund amount mismatch');
                $this->save($operationId,['provider_reference'=>$result['reference'],'status'=>match($result['status']){
                    'succeeded'=>'external_confirmed','pending','requires_action'=>'external_pending',default=>'review'
                }]);
                if($result['status']!=='succeeded'){
                    return ['order_id'=>$orderId,'operation_id'=>$operationId,'status'=>'pending_review','provider_status'=>$result['status']];
                }
            }
            return $this->complete($orderId,$operationId);
        }finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',[$lock]);}
    }

    private function save(string $id,array $fields):void
    {
        $this->db->update('order_mixed_refunds',$fields+['updated_at'=>gmdate('Y-m-d H:i:s')],['operation_id'=>$id]);
    }

    private function complete(string $orderId,string $operationId):array
    {
        return $this->db->transactional(function()use($orderId,$operationId):array{
            $row=$this->db->fetchAssociative('SELECT * FROM order_mixed_refunds WHERE operation_id=? AND order_id=? FOR UPDATE',[$operationId,$orderId]);
            if(!$row)throw new \DomainException('Refund missing');
            if($row['status']==='completed')return $this->result($row);
            if((int)$row['external_cents']>0&&($row['status']!=='external_confirmed'||!$row['provider_reference']))throw new \DomainException('External refund not confirmed');
            if((int)$row['external_cents']===0&&$row['status']!=='reserved')throw new \DomainException('Unexpected refund status');
            $gift=(int)$row['gift_cents'];
            if($gift>0){
                $reservation=$this->db->fetchAssociative('SELECT card_id,status,currency FROM gift_card_reservations WHERE order_id=?',[$orderId]);
                if(!$reservation||$reservation['status']!=='confirmed'||$reservation['currency']!==$row['currency'])throw new \DomainException('Original gift reservation unavailable');
                $card=$this->db->fetchAssociative('SELECT * FROM gift_cards WHERE id=? FOR UPDATE',[$reservation['card_id']]);
                if(!$card||!in_array($card['status'],['active','depleted'],true)||$card['currency']!==$row['currency']||($card['expires_at']!==null&&$card['expires_at']<=gmdate('Y-m-d H:i:s')))throw new \DomainException('Original gift card requires manual review');
                $balance=(int)$card['balance_cents']+$gift;
                if($balance>(int)$card['initial_cents'])throw new \DomainException('Refund exceeds card face value');
                $this->db->update('gift_cards',['balance_cents'=>$balance,'status'=>'active'],['id'=>$card['id']]);
                $this->db->insert('gift_card_operations',['id'=>Uuid::uuid5(Uuid::NAMESPACE_URL,'mixed-gift-refund:'.$operationId)->toString(),'card_id'=>$card['id'],'kind'=>'refund','cents'=>$gift,'balance_after'=>$balance,'created_at'=>gmdate('Y-m-d H:i:s')]);
            }
            $version=1+(int)$this->db->fetchOne('SELECT COALESCE(MAX(version),0) FROM order_mixed_refunds WHERE order_id=?',[$orderId]);
            $this->save($operationId,['status'=>'completed','version'=>$version]);
            $row['status']='completed';$row['version']=$version;
            return $this->result($row);
        });
    }

    private function result(array $row):array
    {
        $version=(int)($row['version']??0);
        if($version<1)throw new \DomainException('Refund confirmation requires reconciliation');
        $total=(int)$this->db->fetchOne("SELECT COALESCE(SUM(requested_cents),0) FROM order_mixed_refunds WHERE order_id=? AND status='completed' AND version<=?",[$row['order_id'],$version]);
        $gross=(int)$this->db->fetchOne('SELECT gross_cents FROM order_tender_allocations WHERE order_id=?',[$row['order_id']]);
        if($total<(int)$row['requested_cents']||$total>$gross)throw new \DomainException('Refund totals inconsistent');
        return ['order_id'=>$row['order_id'],'operation_id'=>$row['operation_id'],'status'=>$total===$gross?'refunded':'partially_refunded','refunded_cents'=>$total,'operation_cents'=>(int)$row['requested_cents'],'external_cents'=>(int)$row['external_cents'],'gift_cents'=>(int)$row['gift_cents'],'currency'=>$row['currency'],'version'=>$version];
    }
}
