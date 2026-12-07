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

    /** Paid orders by first recorded paid transition, excluding incomplete UTC days. */
    public function performance(string $id, int $days): array
    {
        if (!Uuid::isValid($id) || !in_array($days, [7, 30, 90], true)) {
            throw new \InvalidArgumentException('Invalid campaign performance criteria');
        }

        $end = new \DateTimeImmutable('today', new \DateTimeZone('UTC'));
        $start = $end->modify('-' . $days . ' days');
        $previous = $start->modify('-' . $days . ' days');
        $boundary = $start->format('Y-m-d H:i:s');
        $rows = $this->db->fetchAllAssociative(
            "SELECT o.currency,
                CASE WHEN h.paid_at >= ? THEN 'current' ELSE 'previous' END AS period,
                COUNT(*) AS paid_orders,
                SUM(o.cents) AS paid_revenue_minor,
                SUM(c.discount_cents) AS paid_discount_minor
             FROM order_campaign_claims c
             JOIN shop_orders o ON o.id = c.order_id
             JOIN (
                SELECT order_id, MIN(created_at) AS paid_at
                FROM order_status_history WHERE to_status = 'paid'
                GROUP BY order_id
             ) h ON h.order_id = o.id
             WHERE c.campaign_id = ? AND o.status = 'paid'
                AND h.paid_at >= ? AND h.paid_at < ?
             GROUP BY o.currency, period ORDER BY o.currency, period",
            [$boundary, strtolower($id), $previous->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')]
        );

        $items = [];
        foreach ($rows as $row) {
            $currency = $row['currency'];
            $items[$currency] ??= [
                'currency' => $currency,
                'current' => self::performanceMetrics(0, 0, 0),
                'previous' => self::performanceMetrics(0, 0, 0),
            ];
            $items[$currency][$row['period']] = self::performanceMetrics(
                (int) $row['paid_orders'], (int) $row['paid_revenue_minor'], (int) $row['paid_discount_minor']
            );
        }

        return [
            'campaign_id' => strtolower($id),
            'days' => $days,
            'from' => $start->format('Y-m-d'),
            'until_exclusive' => $end->format('Y-m-d'),
            'previous_from' => $previous->format('Y-m-d'),
            'measurement' => 'paid_campaign_discount_claims_with_status_history',
            'refund_adjusted' => false,
            'causal_attribution' => false,
            'items' => array_values($items),
        ];
    }

    public static function performanceMetrics(int $orders, int $revenue, int $discount): array
    {
        return [
            'paid_orders' => $orders,
            'paid_revenue_minor' => $revenue,
            'paid_discount_minor' => $discount,
            'average_order_minor' => $orders > 0 ? (int) round($revenue / $orders) : null,
            'revenue_to_discount_ratio' => $discount > 0 ? round($revenue / $discount, 2) : null,
        ];
    }
}
