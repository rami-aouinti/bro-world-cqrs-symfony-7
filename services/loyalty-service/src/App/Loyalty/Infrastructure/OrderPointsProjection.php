<?php
declare(strict_types=1);
namespace App\Loyalty\Infrastructure;
use App\Loyalty\Domain\PointsPolicy;
use Doctrine\DBAL\Connection;

final readonly class OrderPointsProjection
{
    public function __construct(private Connection $db) {}

    /** Acquire per-order lock within the caller's inbox transaction before any movement write. */
    public function lock(string $orderId): void
    {
        $this->db->executeStatement('INSERT INTO loyalty_order_points (order_id,points) VALUES (?,0) ON DUPLICATE KEY UPDATE order_id=order_id',[$orderId]);
        $this->db->fetchOne('SELECT order_id FROM loyalty_order_points WHERE order_id=? FOR UPDATE',[$orderId]);
    }

    public function link(string $orderId,string $ownerHash,string $currency): void
    {
        $this->lock($orderId);
        $row=$this->db->fetchAssociative('SELECT owner_hash,currency FROM loyalty_order_points WHERE order_id=?',[$orderId]);
        if ($row===false) throw new \LogicException('Missing locked order');
        if ($row['owner_hash']!==null && ($row['owner_hash']!==$ownerHash || $row['currency']!==$currency)) {
            throw new \Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException('Conflicting order owner');
        }
        $this->db->update('loyalty_order_points',['owner_hash'=>$ownerHash,'currency'=>$currency],['order_id'=>$orderId]);
        $this->refresh($orderId);
    }

    public function refresh(string $orderId): void
    {
        $row=$this->db->fetchAssociative('SELECT owner_hash,currency,points FROM loyalty_order_points WHERE order_id=?',[$orderId]);
        if ($row===false || $row['owner_hash']===null) return;
        $totals=$this->db->fetchAssociative("SELECT COALESCE(SUM(CASE WHEN status='captured' THEN amount_minor ELSE 0 END),0) AS captured,COALESCE(SUM(CASE WHEN status<>'captured' THEN amount_minor ELSE 0 END),0) AS refunded FROM loyalty_payment_movements WHERE order_id=? AND currency=?",[$orderId,$row['currency']]);
        if ($totals===false) throw new \LogicException('Missing payment totals');
        $points=PointsPolicy::calculate($row['currency'],(int)$totals['captured'],(int)$totals['refunded']);
        $delta=$points-(int)$row['points'];
        if ($delta===0) return;
        $this->db->insert('loyalty_points_ledger',['order_id'=>$orderId,'owner_hash'=>$row['owner_hash'],'delta'=>$delta,'points_after'=>$points,'created_at'=>gmdate('Y-m-d H:i:s')]);
        $this->db->update('loyalty_order_points',['points'=>$points],['order_id'=>$orderId]);
    }
}
