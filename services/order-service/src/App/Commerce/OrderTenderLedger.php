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

    /** Internal only: record mixed allocation before any external payment. */
    public function recordMixed(string $orderId,int $gross,int $gift,string $currency,string $provider='stripe'):void
    {
        $a=OrderTenderAllocation::allocate($gross,$gift,$currency,$provider);
        if($gift<1||$a['external_cents']<50)throw new \InvalidArgumentException('Invalid mixed tender');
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
        if($row['status']!=='pending')throw new \DomainException('Unsupported tender transition');
        if($reservation['status']!==($target==='settled'?'confirmed':'released'))throw new \DomainException('Reservation state mismatch');
        $external=(int)$row['external_cents'];
        $provider=$row['provider'];
        if($external>0){
            $session=$this->db->fetchAssociative('SELECT provider,status,verified_at FROM order_external_payment_sessions WHERE order_id=? FOR UPDATE',[$orderId]);
            if($target==='settled'&&(!$session||$session['provider']!==$provider||$session['status']!=='captured'||$session['verified_at']===null))throw new \DomainException('Verified capture missing');
            if($target==='released'&&$session&&($session['provider']!==$provider||$session['status']!=='expired'||$session['verified_at']===null))throw new \DomainException('External payment requires review before release');
        }
        OrderTenderAllocation::assertSettled(['gross_cents'=>(int)$row['gross_cents'],'gift_cents'=>(int)$row['gift_cents'],'currency'=>$row['currency'],'provider'=>$provider],(int)$reservation['reserved_cents'],$external,$reservation['currency'],$provider);
        $this->db->update('order_tender_allocations',['status'=>$target,'updated_at'=>gmdate('Y-m-d H:i:s')],['order_id'=>$orderId]);
    }
}
