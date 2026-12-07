<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;

final readonly class OrganizationOnboarding
{
    public function __construct(private Connection $db, private OrganizationManager $organizations) {}

    // Internal workflow. Caller supplies verified OIDC identity, not user input.
    // Organization, owner and pending subscription must share the DBAL connection.
    public function register(string $name, string $slug, string $issuer, string $subject, Plan $plan): string
    {
        return $this->db->transactional(function () use ($name, $slug, $issuer, $subject, $plan): string {
            $id = $this->organizations->provision($name, $slug, $issuer, $subject);
            $this->db->insert('saas_subscriptions', [
                'organization_id'=>$id,
                'plan'=>$plan->value,
                'status'=>SubscriptionStatus::Pending->value,
                'updated_at'=>gmdate('Y-m-d H:i:s'),
            ]);
            return $id;
        });
    }
}
