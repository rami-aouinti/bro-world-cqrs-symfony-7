<?php
declare(strict_types=1);
namespace App\Commerce;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class DigitalPaymentOrchestrator
{
    public function __construct(private Connection $db, private StripeGiftCardProvider $stripe) {}

    private function locked(string $id,string $owner,callable $work): array
    {
        if (!Uuid::isValid($id)) throw new \InvalidArgumentException('Invalid purchase ID');
        $id=strtolower($id);
        $lock='gift-payment:'.$id;
        if (!(int)$this->db->fetchOne('SELECT GET_LOCK(?,5)',[$lock])) throw new \RuntimeException('Purchase busy');
        try {
            $row=$this->db->fetchAssociative('SELECT * FROM gift_card_purchases WHERE id=? AND owner_hash=?',[$id,$owner]);
            if (!$row) throw new \OutOfBoundsException('Purchase not found');
            return $work($row);
        } finally {
            $this->db->fetchOne('SELECT RELEASE_LOCK(?)',[$lock]);
        }
    }

    private function enabled(): void
    {
        if (getenv('GIFT_CARD_PURCHASE_ENABLED')!=='1' || !$this->stripe->enabled()) throw new \DomainException('Gift card payment unavailable');
        $this->key();
    }

    private function key(): string
    {
        $key=getenv('GIFT_CARD_CODE_KEY')?:'';
        if (!preg_match('/^[a-f0-9]{64}$/D',$key)) throw new \DomainException('Gift card code key unavailable');
        return hex2bin($key);
    }

    private function code(string $id): string
    {
        return hash_hmac('sha256','gift-card:v1:'.$id,$this->key());
    }

    public function start(string $id,string $owner): array
    {
        $this->enabled();
        return $this->locked($id,$owner,function(array $purchase):array {
            $id=$purchase['id'];
            if ($purchase['status']!=='pending_payment') throw new \DomainException('Purchase not payable');
            $old=$this->db->fetchAssociative('SELECT provider,provider_reference FROM gift_card_payment_sessions WHERE purchase_id=?',[$id]);
            if ($old) {
                if ($old['provider']!=='stripe') throw new \DomainException('Provider mismatch');
                return $this->stripe->resume($old['provider_reference'],$id,(int)$purchase['amount_cents']);
            }
            // Stripe may retain idempotency keys for only 24 hours. Never blindly
            // retry an unbound remote creation after that window.
            if (strtotime($purchase['created_at'].' UTC') < time()-20*3600) throw new \DomainException('Purchase requires reconciliation');
            $session=$this->stripe->start($id,(int)$purchase['amount_cents']);
            $this->db->insert('gift_card_payment_sessions',['purchase_id'=>$id,'provider'=>'stripe','provider_reference'=>$session['reference'],'created_at'=>gmdate('Y-m-d H:i:s')]);
            return ['url'=>$session['url'],'status'=>'pending_payment'];
        });
    }

    public function refresh(string $id,string $owner): array
    {
        $this->enabled();
        return $this->locked($id,$owner,function(array $purchase):array {
            $id=$purchase['id'];
            if (!in_array($purchase['status'],['activated','pending_payment'],true)) return ['status'=>$purchase['status']];
            $session=$this->db->fetchAssociative('SELECT provider,provider_reference FROM gift_card_payment_sessions WHERE purchase_id=?',[$id]);
            if (!$session || $session['provider']!=='stripe') throw new \DomainException('No payment session');
            $payment=$this->stripe->status($session['provider_reference'],$id,(int)$purchase['amount_cents']);
            if ($payment['reversed']) {
                return $this->db->transactional(function()use($id):array {
                    $card=$this->db->fetchAssociative('SELECT id,balance_cents FROM gift_cards WHERE purchase_id=? FOR UPDATE',[$id]);
                    if ($card) {
                        $this->db->update('gift_cards',['status'=>'suspended'],['id'=>$card['id']]);
                        $this->db->executeStatement("INSERT INTO gift_card_operations (id,card_id,kind,cents,balance_after,created_at) VALUES (?,?,'suspend',0,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE id=id",[Uuid::uuid5(Uuid::NAMESPACE_URL,'gift-card:'.$id.':payment-reversal')->toString(),$card['id'],(int)$card['balance_cents']]);
                    }
                    $this->db->update('gift_card_purchases',['status'=>'payment_review'],['id'=>$id]);
                    return ['status'=>'payment_review'];
                });
            }
            if ($purchase['status']==='activated') {
                if (!$payment['paid']) throw new \RuntimeException('Previously activated payment requires review');
                return $this->activated($id,$purchase['owner_hash']);
            }
            if (!$payment['paid']) {
                if ($payment['expired']) $this->db->update('gift_card_purchases',['status'=>'payment_expired'],['id'=>$id]);
                return ['status'=>$payment['expired']?'payment_expired':'pending_payment'];
            }
            return $this->db->transactional(function()use($id,$purchase):array {
                $current=$this->db->fetchAssociative('SELECT * FROM gift_card_purchases WHERE id=? FOR UPDATE',[$id]);
                if ($current['status']==='activated') return $this->activated($id,$purchase['owner_hash']);
                if ($current['status']!=='pending_payment') throw new \DomainException('Purchase not activatable');
                $config=GiftCardLedger::configuration(json_decode($current['configuration'],true,32,JSON_THROW_ON_ERROR));
                $amount=(int)$current['amount_cents'];
                if ($amount!==$config['amount_cents'] || $current['currency']!=='EUR') throw new \DomainException('Purchase amount mismatch');
                $cardId=Uuid::uuid4()->toString();
                $now=gmdate('Y-m-d H:i:s');
                $this->db->insert('gift_cards',['id'=>$cardId,'purchase_id'=>$id,'owner_hash'=>$current['owner_hash'],'code_hash'=>hash('sha256',$this->code($id)),'currency'=>'EUR','initial_cents'=>$amount,'balance_cents'=>$amount,'status'=>'active','design'=>$config['design'],'sender'=>$config['sender'],'recipient'=>$config['recipient'],'message'=>$config['message'],'created_at'=>$now,'expires_at'=>null]);
                $this->db->insert('gift_card_operations',['id'=>Uuid::uuid5(Uuid::NAMESPACE_URL,'gift-card:'.$id.':activation')->toString(),'card_id'=>$cardId,'kind'=>'credit','cents'=>$amount,'balance_after'=>$amount,'created_at'=>$now]);
                $this->db->update('gift_card_purchases',['status'=>'activated'],['id'=>$id]);
                return $this->activated($id,$current['owner_hash']);
            });
        });
    }

    private function activated(string $id,string $owner): array
    {
        $row=$this->db->fetchAssociative('SELECT id,code_hash,status,balance_cents,currency FROM gift_cards WHERE purchase_id=? AND owner_hash=?',[$id,$owner]);
        if (!$row) throw new \RuntimeException('Activated card missing');
        if (!in_array($row['status'],['active','depleted'],true)) return ['status'=>'payment_review','card_status'=>$row['status']];
        $code=$this->code($id);
        if (!hash_equals($row['code_hash'],hash('sha256',$code))) throw new \RuntimeException('Gift card key mismatch');
        return ['status'=>'activated','card_id'=>$row['id'],'card_status'=>$row['status'],'balance_cents'=>(int)$row['balance_cents'],'currency'=>$row['currency'],'code'=>$code];
    }
}
