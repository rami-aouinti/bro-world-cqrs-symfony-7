<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

interface StripeTestGateway
{
    public function createPortal(array $parameters): array;
    public function retrieveSubscription(string $subscriptionId): array;
    public function retrievePrice(string $priceId): array;
    public function retrieveCustomer(string $customerId): array;
    public function createCheckout(array $parameters, string $idempotencyKey): array;
    public function retrieveCheckout(string $sessionId): array;
}
