<?php
declare(strict_types=1);
namespace App\Commerce;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class GiftCardOrderRefund
{
    public function __construct(private Connection $db) {}

    /** Only approved internal return workflow may invoke this operation. */
    public function refund(string $orderId,string $operationId,int $cents):array
    {
        if(!Uuid::isValid($orderId)||!Uuid::isValid($operationId)||$cents<1)throw new \InvalidArgumentException('Invalid refund');
        $orderId=strtolower($orderId);$operationId=strtolower($operationId);
        return $this->db->transactional(function()use($orderId,$operationId,$cents):array {
            $order=$this->db->fetchAssociative('SELECT status,shipment_status,cents,currency FROM shop_orders WHERE id=? FOR UPDATE',[$orderId]);
            if(!$order)throw new \OutOfBoundsException('Order not found');
            $tender=$this->db->fetchAssociative('SELECT * FROM order_tender_allocations WHERE order_id=? FOR UPDATE',[$orderId]);
            if(!$tender)throw new \DomainException('Gift card tender missing');
            if($order['status']!=='paid'||$order['shipment_status']!=='delivered'||$tender['status']!=='settled'||(int)$tender['external_cents']!==0||$tender['provider']!==null)throw new \DomainException('Gift refund unavailable');
            $reservation=$this->db->fetchAssociative('SELECT card_id,reserved_cents,status,currency FROM gift_card_reservations WHERE order_id=?',[$orderId]);
            if(!$reservation||$reservation['status']!=='confirmed'||(int)$reservation['reserved_cents']!==(int)$order['cents']||$reservation['currency']!==$order['currency'])throw new \DomainException('Reservation mismatch');
            OrderTenderAllocation::assertSettled(['gross_cents'=>(int)$tender['gross_cents'],'gift_cents'=>(int)$tender['gift_cents'],'currency'=>$tender['currency'],'provider'=>null],(int)$reservation['reserved_cents'],0,$order['currency'],null);
            $previous=$this->db->fetchAssociative('SELECT order_id,cents,version FROM order_gift_refunds WHERE operation_id=?',[$operationId]);
            $total=(int)$this->db->fetchOne('SELECT COALESCE(SUM(cents),0) FROM order_gift_refunds WHERE order_id=?',[$orderId]);
            if($previous){
                if($previous['order_id']!==$orderId||(int)$previous['cents']!==$cents)throw new \DomainException('Refund operation conflict');
                return $this->result($orderId,$total,(int)$tender['gift_cents'],(int)$previous['version']);
            }
            if($cents>(int)$tender['gift_cents']-$total)throw new \DomainException('Refund exceeds original tender');
            $card=$this->db->fetchAssociative('SELECT * FROM gift_cards WHERE id=? FOR UPDATE',[$reservation['card_id']]);
            if(!$card||!in_array($card['status'],['active','depleted'],true)||$card['currency']!==$order['currency']||($card['expires_at']!==null&&$card['expires_at']<=gmdate('Y-m-d H:i:s')))throw new \DomainException('Original gift card requires manual review');
            $balance=(int)$card['balance_cents']+$cents;
            if($balance>(int)$card['initial_cents'])throw new \DomainException('Refund balance exceeds face value');
            $version=1+(int)$this->db->fetchOne('SELECT COALESCE(MAX(version),0) FROM order_gift_refunds WHERE order_id=?',[$orderId]);
            $now=gmdate('Y-m-d H:i:s');
            $this->db->insert('order_gift_refunds',['operation_id'=>$operationId,'order_id'=>$orderId,'cents'=>$cents,'version'=>$version,'created_at'=>$now]);
            $this->db->update('gift_cards',['balance_cents'=>$balance,'status'=>'active'],['id'=>$card['id']]);
            $this->db->insert('gift_card_operations',['id'=>Uuid::uuid5(Uuid::NAMESPACE_URL,'gift-refund:'.$operationId)->toString(),'card_id'=>$card['id'],'kind'=>'refund','cents'=>$cents,'balance_after'=>$balance,'created_at'=>$now]);
            return $this->result($orderId,$total+$cents,(int)$tender['gift_cents'],$version);
        });
    }
    private function result(string $id,int $total,int $gross,int $version):array
    {
        return ['order_id'=>$id,'status'=>$total===$gross?'refunded':'partially_refunded','refunded_cents'=>$total,'version'=>$version];
    }
}
