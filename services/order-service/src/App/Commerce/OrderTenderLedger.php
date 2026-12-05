<?php
declare(strict_types=1);
namespace App\Commerce;
use Doctrine\DBAL\Connection;

final readonly class OrderTenderLedger
{
    public function __construct(private Connection $db) {}

    /** Caller holds checkout lock and transaction. */
    public function recordGiftOnly(string $orderId,int $gross,string $currency):void
    {
        $a=OrderTenderAllocation::allocate($gross,$gross,$currency,null);
        $now=gmdate('Y-m-d H:i:s');
        $this->db->insert('order_tender_allocations',['order_id'=>$orderId,...$a,'status'=>'pending','created_at'=>$now,'updated_at'=>$now]);
    }

    /** Caller commits order status, reservation and tender state together. */
    public function finalize(string $orderId,string $target):void
    {
        if(!in_array($target,['settled','released'],true))throw new \InvalidArgumentException('Invalid tender state');
        $row=$this->db->fetchAssociative('SELECT * FROM order_tender_allocations WHERE order_id=? FOR UPDATE',[$orderId]);
        $reservation=$this->db->fetchAssociative('SELECT reserved_cents,currency,status FROM gift_card_reservations WHERE order_id=?',[$orderId]);
        if(!$row&&!$reservation)return;
        if(!$row||!$reservation)throw new \DomainException('Tender ledger missing');
        if($row['status']===$target)return;
        if($row['status']!=='pending'||(int)$row['external_cents']!==0||$row['provider']!==null)throw new \DomainException('Unsupported tender transition');
        if($reservation['status']!==($target==='settled'?'confirmed':'released'))throw new \DomainException('Reservation state mismatch');
        OrderTenderAllocation::assertSettled(['gross_cents'=>(int)$row['gross_cents'],'gift_cents'=>(int)$row['gift_cents'],'currency'=>$row['currency'],'provider'=>null],(int)$reservation['reserved_cents'],0,$reservation['currency'],null);
        $this->db->update('order_tender_allocations',['status'=>$target,'updated_at'=>gmdate('Y-m-d H:i:s')],['order_id'=>$orderId]);
    }
}
