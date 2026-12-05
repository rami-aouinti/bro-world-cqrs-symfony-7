<?php
declare(strict_types=1);
namespace App\Commerce;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

/** Internal checkout primitives; not callable by customers directly. */
final readonly class GiftCardReservation
{
    public function __construct(private Connection $db) {}

    /** Read-only estimate. A quote never holds funds. */
    public function preview(string $code,int $requested,string $currency): int
    {
        if (!preg_match('/^[a-f0-9]{64}$/D',$code) || $requested<1 || $currency!=='EUR') {
            throw new \InvalidArgumentException('Gift card unavailable');
        }
        $card=$this->db->fetchAssociative('SELECT balance_cents,status,currency,expires_at FROM gift_cards WHERE code_hash=?',[hash('sha256',$code)]);
        if (!$card || $card['status']!=='active' || $card['currency']!==$currency
            || ($card['expires_at']!==null && $card['expires_at']<=gmdate('Y-m-d H:i:s'))
            || (int)$card['balance_cents']<1) {
            throw new \InvalidArgumentException('Gift card unavailable');
        }
        return min($requested,(int)$card['balance_cents']);
    }

    public function reserve(string $orderId,string $owner,string $code,int $requested,string $currency): array
    {
        if (!Uuid::isValid($orderId) || !preg_match('/^[a-f0-9]{64}$/D',$owner)
            || !preg_match('/^[a-f0-9]{64}$/D',$code) || $requested<1 || $currency!=='EUR') {
            throw new \InvalidArgumentException('Invalid gift card reservation');
        }
        $orderId=strtolower($orderId);
        return $this->db->transactional(function()use($orderId,$owner,$code,$requested,$currency):array {
            $card=$this->db->fetchAssociative('SELECT * FROM gift_cards WHERE code_hash=? FOR UPDATE',[hash('sha256',$code)]);
            if (!$card) throw new \DomainException('Gift card unavailable');
            $old=$this->db->fetchAssociative('SELECT * FROM gift_card_reservations WHERE order_id=? FOR UPDATE',[$orderId]);
            if ($old) {
                if ($old['card_id']!==$card['id'] || $old['owner_hash']!==$owner || (int)$old['requested_cents']!==$requested || $old['currency']!==$currency || $old['status']==='released') {
                    throw new \DomainException('Reservation conflict');
                }
                return $this->response($old);
            }
            $now=gmdate('Y-m-d H:i:s');
            if ($card['status']!=='active' || $card['currency']!==$currency || ($card['expires_at']!==null && $card['expires_at']<=$now)) {
                throw new \DomainException('Gift card unavailable');
            }
            $amount=min($requested,(int)$card['balance_cents']);
            if ($amount<1) throw new \DomainException('Gift card unavailable');
            $after=(int)$card['balance_cents']-$amount;
            $this->db->update('gift_cards',['balance_cents'=>$after,'status'=>$after===0?'depleted':'active'],['id'=>$card['id']]);
            $row=['order_id'=>$orderId,'card_id'=>$card['id'],'owner_hash'=>$owner,'requested_cents'=>$requested,'reserved_cents'=>$amount,'currency'=>$currency,'status'=>'reserved','created_at'=>$now,'updated_at'=>$now];
            $this->db->insert('gift_card_reservations',$row);
            $this->journal($row,'reserve',$after,$now);
            return $this->response($row);
        });
    }

    /** Caller must verify order payment and commit order status in the same transaction. */
    public function confirm(string $orderId): array {return $this->transition($orderId,'confirmed');}
    /** Caller must verify cancellation or failed payment before release. */
    public function release(string $orderId): array {return $this->transition($orderId,'released');}

    private function transition(string $orderId,string $target): array
    {
        if (!Uuid::isValid($orderId)) throw new \InvalidArgumentException('Invalid order ID');
        $orderId=strtolower($orderId);
        return $this->db->transactional(function()use($orderId,$target):array {
            $cardId=$this->db->fetchOne('SELECT card_id FROM gift_card_reservations WHERE order_id=?',[$orderId]);
            if ($cardId===false) return [];
            // Same lock order as reserve: card first, reservation second.
            $card=$this->db->fetchAssociative('SELECT * FROM gift_cards WHERE id=? FOR UPDATE',[$cardId]);
            $row=$this->db->fetchAssociative('SELECT * FROM gift_card_reservations WHERE order_id=? FOR UPDATE',[$orderId]);
            if (!$card || !$row || $row['card_id']!==$cardId) throw new \RuntimeException('Reservation inconsistent');
            if ($row['status']===$target) return $this->response($row);
            if ($row['status']!=='reserved') throw new \DomainException('Reservation already finalized');
            $now=gmdate('Y-m-d H:i:s');
            $balance=(int)$card['balance_cents'];
            if ($target==='released') {
                $balance+=(int)$row['reserved_cents'];
                if ($balance>(int)$card['initial_cents']) throw new \RuntimeException('Gift card balance invariant violated');
                $status=$card['status']==='depleted'?'active':$card['status'];
                $this->db->update('gift_cards',['balance_cents'=>$balance,'status'=>$status],['id'=>$cardId]);
            } elseif (!in_array($card['status'],['active','depleted'],true)) {
                throw new \DomainException('Gift card unavailable');
            }
            $this->db->update('gift_card_reservations',['status'=>$target,'updated_at'=>$now],['order_id'=>$orderId]);
            $this->journal($row,$target==='confirmed'?'confirm':'release',$balance,$now);
            $row['status']=$target;
            return $this->response($row);
        });
    }

    private function journal(array $row,string $kind,int $balance,string $now):void
    {
        $this->db->insert('gift_card_operations',['id'=>Uuid::uuid5(Uuid::NAMESPACE_URL,'gift-reservation:'.$row['order_id'].':'.$kind)->toString(),'card_id'=>$row['card_id'],'kind'=>$kind,'cents'=>(int)$row['reserved_cents'],'balance_after'=>$balance,'created_at'=>$now]);
    }

    private function response(array $row):array
    {
        return ['order_id'=>$row['order_id'],'reserved_cents'=>(int)$row['reserved_cents'],'currency'=>$row['currency'],'status'=>$row['status']];
    }
}
