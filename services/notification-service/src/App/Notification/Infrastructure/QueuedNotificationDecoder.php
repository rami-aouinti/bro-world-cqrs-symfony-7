<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\Notification;
use App\Notification\Domain\NotificationFactory;

final class QueuedNotificationDecoder
{
    public static function decode(string $channel, string $payload): Notification
    {
        try {
            $data = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            throw new \InvalidArgumentException('Invalid queued notification JSON', 0, $error);
        }

        if (!is_array($data) || array_is_list($data)) {
            throw new \InvalidArgumentException('Invalid queued notification payload');
        }

        foreach (['invoice_id', 'sha256', 'invoice_number', 'newsletter_delivery_id', 'cart_recovery_id'] as $field) {
            if (isset($data[$field]) && !is_string($data[$field])) {
                throw new \InvalidArgumentException('Invalid queued notification reference');
            }
        }

        return NotificationFactory::create(['channel' => $channel] + $data, true);
    }
}
