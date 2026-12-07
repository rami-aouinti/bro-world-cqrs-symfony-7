<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;

final readonly class SaasAdminOverview
{
    public function __construct(private Connection $db) {}

    public function overview(): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $rows = $this->db->fetchAllAssociative("SELECT s.plan, COUNT(*) AS total FROM saas_subscriptions s JOIN saas_organizations o ON o.id=s.organization_id WHERE o.status='active' AND s.status='active' AND s.access_until > ? GROUP BY s.plan", [$now]);
        $mrr = 0;
        $plans = [];
        foreach (Plan::cases() as $plan) {
            $count = 0;
            foreach ($rows as $row) {
                if ($row['plan'] === $plan->value) {
                    $count += (int) $row['total'];
                }
            }
            $mrr += $count * $plan->monthlyPriceInCents();
            $plans[] = ['plan'=>$plan->value,'monthly_price_cents'=>$plan->monthlyPriceInCents(),'active_count'=>$count,'connector_limit'=>$plan->connectorLimit(),'product_limit'=>$plan->productLimit()];
        }
        return [
            'currency'=>'EUR',
            'as_of'=>$now.'Z',
            'organizations'=>$this->db->fetchAllAssociative('SELECT status, COUNT(*) AS total FROM saas_organizations GROUP BY status'),
            'subscriptions'=>$this->db->fetchAllAssociative('SELECT status, COUNT(*) AS total FROM saas_subscriptions GROUP BY status'),
            'sandbox_subscriptions'=>$this->db->fetchAllAssociative('SELECT status, COUNT(*) AS total FROM saas_stripe_test_subscriptions GROUP BY status'),
            'owned_connections'=>(int) $this->db->fetchOne('SELECT COUNT(*) FROM saas_connection_ownership'),
            'plans'=>$plans,
            'estimated_mrr_cents'=>$mrr,
            'estimated_arr_cents'=>$mrr*12,
            'collected_revenue_cents'=>null,
            'churn_rate'=>null,
        ];
    }

    public function organizations(int $limit, int $offset): array
    {
        $limit = max(1,min(100,$limit));
        $offset = max(0,min(100000,$offset));
        $items = $this->db->fetchAllAssociative(
            'SELECT o.id,o.name,o.slug,o.status,o.created_at,s.plan,s.status AS subscription_status,s.access_until,(SELECT COUNT(*) FROM saas_memberships m WHERE m.organization_id=o.id) AS members,(SELECT COUNT(*) FROM saas_connection_ownership c WHERE c.organization_id=o.id) AS connections FROM saas_organizations o LEFT JOIN saas_subscriptions s ON s.organization_id=o.id ORDER BY o.created_at DESC,o.id DESC LIMIT '.$limit.' OFFSET '.$offset
        );
        return ['items'=>$items,'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM saas_organizations'),'limit'=>$limit,'offset'=>$offset];
    }
}
