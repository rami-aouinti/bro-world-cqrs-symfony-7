<?php
declare(strict_types=1);
namespace App\Commerce;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

/** Internal saga primitive. Caller must hold the checkout lock and reserve stock first.
 * No HTTP route is exposed until inventory compensation and external refunds are integrated.
 */
final readonly class OrderExternalPayment
{
    public function __construct(private Connection $db,private StripeGiftCardProvider $stripe,private PayPalGiftCardProvider $paypal){}
    private function tender(string $orderId,string $owner):array
    {
        if(!Uuid::isValid($orderId))throw new \InvalidArgumentException('Invalid order');
        $row=$this->db->fetchAssociative("SELECT t.*,o.status AS order_status,o.cents AS order_cents,o.currency AS order_currency FROM order_tender_allocations t JOIN shop_orders o ON o.id=t.order_id WHERE o.id=? AND o.owner_hash=?",[$orderId,$owner]);
        if(!$row||$row['status']!=='pending'||$row['order_status']!=='reserved'||!in_array($row['provider'],['stripe','paypal'],true)||$row['currency']!=='EUR'||$row['order_currency']!==$row['currency']||(int)$row['order_cents']!==(int)$row['gross_cents']||(int)$row['gift_cents']<1||(int)$row['external_cents']<50)throw new \DomainException('Order not payable');
        $this->provider($row['provider']);
        $allocation=OrderTenderAllocation::allocate((int)$row['gross_cents'],(int)$row['gift_cents'],$row['currency'],$row['provider']);
        if($allocation['external_cents']!==(int)$row['external_cents'])throw new \DomainException('Tender mismatch');
        $reservation=$this->db->fetchAssociative("SELECT reserved_cents,status,currency FROM gift_card_reservations WHERE order_id=?",[$orderId]);
        if(!$reservation||$reservation['status']!=='reserved'||(int)$reservation['reserved_cents']!==$allocation['gift_cents']||$reservation['currency']!==$row['currency'])throw new \DomainException('Gift reservation mismatch');
        if(!(int)$this->db->fetchOne("SELECT COUNT(*) FROM order_steps WHERE order_id=?",[$orderId])||(int)$this->db->fetchOne("SELECT COUNT(*) FROM order_steps WHERE order_id=? AND status<>'reserved'",[$orderId]))throw new \DomainException('Stock not reserved');
        return $row;
    }
    private function provider(string $name):StripeGiftCardProvider|PayPalGiftCardProvider
    {
        $adapter=match($name){'stripe'=>$this->stripe,'paypal'=>$this->paypal,default=>throw new \DomainException('Unsupported provider')};
        if(getenv('ORDER_REAL_'.strtoupper($name).'_ENABLED')!=='1'||!$adapter->enabled())throw new \DomainException('External payment disabled');
        return $adapter;
    }
    public function start(string $orderId,string $owner):array
    {
        $row=$this->tender($orderId,$owner);
        $orderId=$row['order_id'];$amount=(int)$row['external_cents'];$provider=$row['provider'];$adapter=$this->provider($provider);
        $this->db->executeStatement("INSERT INTO order_external_payment_sessions(order_id,provider,created_at,status) VALUES(?,?,UTC_TIMESTAMP(),'creating') ON DUPLICATE KEY UPDATE order_id=order_id",[$orderId,$provider]);
        $session=$this->db->fetchAssociative('SELECT * FROM order_external_payment_sessions WHERE order_id=?',[$orderId]);
        if(!$session||$session['provider']!==$row['provider'])throw new \DomainException('Payment binding mismatch');
        if($session['provider_reference']!==null)return $adapter->resume($session['provider_reference'],$orderId,$amount)+['provider'=>$provider];
        if(strtotime($session['created_at'].' UTC')<time()-($provider==='paypal'?5:20)*3600)throw new \DomainException('Unbound payment requires reconciliation');
        $created=$adapter->startOrder($orderId,$amount);
        $this->db->update('order_external_payment_sessions',['provider_reference'=>$created['reference'],'status'=>'pending'],['order_id'=>$orderId]);
        return array_intersect_key($created,array_flip(['url','status']))+['provider'=>$provider,'status'=>'pending_payment'];
    }
    public function verify(string $orderId,string $owner):array
    {
        $row=$this->tender($orderId,$owner);
        $session=$this->db->fetchAssociative('SELECT * FROM order_external_payment_sessions WHERE order_id=?',[$row['order_id']]);
        if(!$session||$session['provider']!==$row['provider']||!is_string($session['provider_reference']))throw new \DomainException('Payment session unavailable');
        $result=$this->provider($row['provider'])->status($session['provider_reference'],$row['order_id'],(int)$row['external_cents']);
        $status=$result['reversed']?'review':($result['paid']?'captured':($result['expired']?'expired':'pending'));
        $this->db->update('order_external_payment_sessions',['status'=>$status,'verified_at'=>gmdate('Y-m-d H:i:s')],['order_id'=>$row['order_id']]);
        return ['status'=>$status,'captured_cents'=>$status==='captured'?(int)$row['external_cents']:0,'currency'=>$row['currency'],'provider'=>$row['provider']];
    }
}
