<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\EmailNotification;
use App\Notification\Domain\Notification;

final readonly class DeliveryConsent
{
    public function __construct(private NewsletterConsentCheck $newsletter)
    {
    }

    public function allowed(Notification $notification, string $jobId): bool
    {
        if (!$notification instanceof EmailNotification) {
            return true;
        }

        if ($notification->newsletterDeliveryId !== null) {
            return $notification->newsletterDeliveryId === $jobId
                && $this->newsletter->allowed($jobId, $notification->recipient);
        }

        if ($notification->cartRecoveryId !== null) {
            return $notification->cartRecoveryId === $jobId
                && CartRecoveryCheck::allowed($jobId, $notification->recipient);
        }

        return true;
    }
}
