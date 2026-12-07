<?php

declare(strict_types=1);

namespace App\Notification\Domain;

enum NotificationChannel: string
{
    case Email = 'email';
    case Push = 'push';
    case Sms = 'sms';
    case Webhook = 'webhook';
    case InApp = 'in_app';

    /** @return list<string> */
    public static function activeValues(): array
    {
        return [self::Email->value, self::Push->value];
    }

    /** @return list<string> */
    public static function observableValues(): array
    {
        return [...self::activeValues(), self::Sms->value];
    }

    public function isActive(): bool
    {
        return in_array($this->value, self::activeValues(), true);
    }
}
