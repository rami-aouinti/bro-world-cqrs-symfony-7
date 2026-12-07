<?php

declare(strict_types=1);

namespace Tests;

use App\Notification\Domain\EmailNotification;
use App\Notification\Domain\PushNotification;
use App\Notification\Infrastructure\DeliveryConsent;
use App\Notification\Infrastructure\NewsletterConsentCheck;
use PHPUnit\Framework\TestCase;

final class DeliveryConsentTest extends TestCase
{
    private const ID = '12345678-1234-4234-8234-123456789abc';

    public function testTransactionalEmailAndPushDoNotRequireMarketingConsent(): void
    {
        $consent = new DeliveryConsent(new NewsletterConsentCheck());
        self::assertTrue($consent->allowed(new EmailNotification('buyer@example.test', 'Order', 'Ready'), self::ID));
        self::assertTrue($consent->allowed(new PushNotification('user-123', 'Order', 'Ready'), self::ID));
    }

    public function testMismatchedNewsletterReferenceIsDeniedWithoutNetwork(): void
    {
        $consent = new DeliveryConsent(new NewsletterConsentCheck());
        $notification = new EmailNotification('buyer@example.test', 'Newsletter', 'Hello', newsletterDeliveryId: self::ID);
        self::assertFalse($consent->allowed($notification, '87654321-4321-4321-8321-cba987654321'));
    }

    public function testMismatchedRecoveryReferenceIsDeniedWithoutNetwork(): void
    {
        $consent = new DeliveryConsent(new NewsletterConsentCheck());
        $notification = new EmailNotification('buyer@example.test', 'Cart', 'Hello', cartRecoveryId: self::ID);
        self::assertFalse($consent->allowed($notification, '87654321-4321-4321-8321-cba987654321'));
    }
}
