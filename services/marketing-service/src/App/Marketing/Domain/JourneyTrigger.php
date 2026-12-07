<?php

declare(strict_types=1);

namespace App\Marketing\Domain;

enum JourneyTrigger: string
{
    case NewsletterConfirmed = 'newsletter_confirmed';
    case CartInactive = 'cart_inactive';
    case PurchasePaid = 'purchase_paid';

    public function executable(): bool
    {
        return $this === self::NewsletterConfirmed;
    }

    public function blocker(): ?string
    {
        return match ($this) {
            self::NewsletterConfirmed => null,
            self::CartInactive => 'consent_bound_cart_event_integration_required',
            self::PurchasePaid => 'verified_subscriber_identity_and_purchase_event_integration_required',
        };
    }
}
