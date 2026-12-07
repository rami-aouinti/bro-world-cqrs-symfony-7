<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\Notification;
use App\Notification\Domain\SmsNotification;
use App\Notification\Domain\SmsDeliveryMode;

final readonly class SmsTransport implements Transport
{
    public function __construct(private SmsProvider $provider, private bool $enabled) {}

    public function send(Notification $notification, string $id): void
    {
        if (!$this->enabled || !$notification instanceof SmsNotification) {
            throw new \LogicException('SMS transport disabled or invalid notification');
        }
        if ($notification->mode !== SmsDeliveryMode::Sandbox) {
            throw new SmsProviderException(false);
        }
        $this->provider->send($notification, $id);
    }
}
