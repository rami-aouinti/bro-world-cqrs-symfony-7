<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Ramsey\Uuid\Uuid;

final readonly class StripeCheckoutParameters
{
    public function __construct(private StripeSandboxConfig $config) {}

    // Internal request builder only. Caller must authorize the organization owner
    // and reserve a unique checkout attempt before sending any Stripe request.
    public function build(string $organizationId, Plan $plan, string $customerId): array
    {
        if (!Uuid::isValid($organizationId) || !preg_match('/^cus_[A-Za-z0-9_]+$/D', $customerId)) {
            throw new \InvalidArgumentException('Invalid billing identifiers.');
        }
        $origin = rtrim($this->config->portalOrigin, '/');
        return [
            'mode' => 'subscription',
            'customer' => $customerId,
            'client_reference_id' => $organizationId,
            'line_items' => [['price' => $this->config->priceFor($plan), 'quantity' => 1]],
            'metadata' => ['organization_id' => $organizationId],
            'subscription_data' => ['metadata' => ['organization_id' => $organizationId]],
            'success_url' => $origin . '/billing/success?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $origin . '/billing',
        ];
    }

    public function portal(string $customerId): array
    {
        if (!preg_match('/^cus_[A-Za-z0-9_]+$/D', $customerId)) {
            throw new \InvalidArgumentException('Invalid billing customer.');
        }
        return ['customer' => $customerId, 'return_url' => rtrim($this->config->portalOrigin, '/') . '/billing'];
    }
}
