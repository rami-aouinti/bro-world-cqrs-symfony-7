<?php
declare(strict_types=1);
namespace App\Commerce;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class CampaignAnalytics
{
    public function __construct(private Connection $db) {}

    /** Lifetime metrics grouped by currency, from authoritative order snapshots. */
    public function read(string $id): array
    {
        if (!Uuid::isValid($id)) throw new \InvalidArgumentException('Invalid campaign ID');
        $rows=$this->db->fetchAllAssociative(
            "SELECT o.currency,
              COUNT(*) AS claims,
              SUM(CASE WHEN o.status='paid' THEN 1 ELSE 0 END) AS paid_orders,
              SUM(CASE WHEN o.status='paid' THEN o.cents ELSE 0 END) AS paid_revenue_minor,
              SUM(CASE WHEN o.status='paid' THEN c.discount_cents ELSE 0 END) AS paid_discount_minor,
              SUM(CASE WHEN c.released_at IS NULL AND o.status NOT IN ('paid','cancelled') THEN 1 ELSE 0 END) AS reserved_orders,
              SUM(CASE WHEN c.released_at IS NULL AND o.status NOT IN ('paid','cancelled') THEN c.discount_cents ELSE 0 END) AS reserved_discount_minor,
              SUM(CASE WHEN c.released_at IS NULL THEN c.discount_cents ELSE 0 END) AS committed_budget_minor,
              SUM(CASE WHEN c.released_at IS NULL THEN 1 ELSE 0 END) AS committed_uses,
              SUM(CASE WHEN o.status='cancelled' THEN 1 ELSE 0 END) AS cancelled_orders
             FROM order_campaign_claims c JOIN shop_orders o ON o.id=c.order_id
             WHERE c.campaign_id=? GROUP BY o.currency ORDER BY o.currency",[strtolower($id)]);
        foreach ($rows as &$row) {
            foreach ($row as $key=>$value) if ($key!=='currency') $row[$key]=(int)$value;
        }
        unset($row);
        return ['campaign_id'=>strtolower($id),'items'=>$rows,'as_of'=>gmdate('Y-m-d\TH:i:s\Z')];
    }
}
