<?php
declare(strict_types=1);
namespace App\Payment\Application;

use Doctrine\DBAL\Connection;

final readonly class PaymentQuery
{
    public function __construct(private Connection $db) {}
    public function owned(string $id, string $owner): array|false
    {
        return $this->db->fetchAssociative('SELECT order_id,cents,currency,status,created_at,captured_cents,refunded_cents,version FROM shop_payments WHERE order_id=? AND owner_hash=?',[$id,$owner]);
    }
    public function adminById(string $id): array|false
    {
        $row = $this->db->fetchAssociative('SELECT order_id,cents,currency,status,created_at,captured_cents,refunded_cents,version FROM shop_payments WHERE order_id=?',[$id]);
        if (!$row) return false;
        $row['history'] = $this->db->fetchAllAssociative('SELECT event_type AS status,amount AS cents,version,occurred_at FROM payment_events WHERE order_id=? ORDER BY version',[$id]);
        return $row;
    }
    public function recent(int $limit,int $offset,?string $status): array
    {
        $where = $status === null ? '' : ' WHERE status=?';
        return $this->db->fetchAllAssociative('SELECT order_id,cents,currency,status,created_at,captured_cents,refunded_cents,version FROM shop_payments'.$where.' ORDER BY created_at DESC,order_id DESC LIMIT '.$limit.' OFFSET '.$offset,$status === null ? [] : [$status]);
    }
}
