<?php
declare(strict_types=1);
namespace App\Commerce;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

/** Internal refund allocation only. Does not issue refunds or expose a public route. */
final readonly class MixedRefundLedger
{
    public function __construct(private Connection $db){}
    public function reserve(string $orderId,string $operationId,int $cents):array
    {
        if(!Uuid::isValid($orderId)||!Uuid::isValid($operationId)||$cents<1)throw new \InvalidArgumentException('Invalid refund operation');
        $orderId=strtolower($orderId);$operationId=strtolower($operationId);
        return $this->db->transactional(function()use($orderId,$operationId,$cents):array{
            $order=$this->db->fetchAssociative('SELECT status,shipment_status,cents,currency FROM shop_orders WHERE id=? FOR UPDATE',[$orderId]);
            $t=$this->db->fetchAssociative('SELECT * FROM order_tender_allocations WHERE order_id=? FOR UPDATE',[$orderId]);
            if(!$order||!$t||$order['status']!=='paid'||$order['shipment_status']!=='delivered'||$t['status']!=='settled'||!in_array($t['provider'],['stripe','paypal'],true)||(int)$t['gross_cents']!==(int)$order['cents']||$order['currency']!==$t['currency']||(int)$t['gift_cents']<1||(int)$t['external_cents']<1)throw new \DomainException('Mixed refund unavailable');
            $old=$this->db->fetchAssociative('SELECT * FROM order_mixed_refunds WHERE operation_id=? FOR UPDATE',[$operationId]);
            if($old){
                if($old['order_id']!==$orderId||(int)$old['requested_cents']!==$cents)throw new \DomainException('Refund operation conflict');
                return $old;
            }
            $session=$this->db->fetchAssociative('SELECT provider,status,verified_at,provider_reference FROM order_external_payment_sessions WHERE order_id=?',[$orderId]);
            $reservation=$this->db->fetchAssociative('SELECT reserved_cents,currency,status FROM gift_card_reservations WHERE order_id=?',[$orderId]);
            if(!$session||$session['provider']!==$t['provider']||$session['status']!=='captured'||!$session['verified_at']||!$session['provider_reference']||!$reservation||$reservation['status']!=='confirmed'||$reservation['currency']!==$t['currency'])throw new \DomainException('Settlement evidence missing');
            $allocation=OrderTenderAllocation::allocate((int)$t['gross_cents'],(int)$t['gift_cents'],$t['currency'],$t['provider']);
            OrderTenderAllocation::assertSettled($allocation,(int)$reservation['reserved_cents'],(int)$t['external_cents'],$order['currency'],$session['provider']);
            if((int)$this->db->fetchOne("SELECT COUNT(*) FROM order_mixed_refunds WHERE order_id=? AND status<>'completed'",[$orderId]))throw new \DomainException('Previous refund requires resolution');
            $used=$this->db->fetchAssociative('SELECT COALESCE(SUM(gift_cents),0) AS gift,COALESCE(SUM(external_cents),0) AS external FROM order_mixed_refunds WHERE order_id=?',[$orderId]);
            $split=OrderTenderAllocation::refund($allocation,(int)$used['gift'],(int)$used['external'],$cents);
            $now=gmdate('Y-m-d H:i:s');
            $row=['operation_id'=>$operationId,'order_id'=>$orderId,'requested_cents'=>$cents,...$split,'status'=>'reserved','created_at'=>$now,'updated_at'=>$now];
            $this->db->insert('order_mixed_refunds',$row);
            return $row;
        });
    }
}
