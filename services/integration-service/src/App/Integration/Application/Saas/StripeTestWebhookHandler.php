<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

final readonly class StripeTestWebhookHandler
{
    public function __construct(
        private StripeTestWebhookVerifier $verifier,
        private StripeTestCheckoutCompletion $completion,
        private StripeTestSubscriptionReconciler $reconciler,
    ) {}

    // Internal entry point; no public Symfony route is enabled.
    public function handle(string $body, string $signature): bool
    {
        $event = $this->verifier->verify($body, $signature, new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        return $event['type'] === 'checkout.session.completed'
            ? $this->completion->completeVerifiedEvent($event)
            : $this->reconciler->reconcileVerifiedEvent($event);
    }
}
