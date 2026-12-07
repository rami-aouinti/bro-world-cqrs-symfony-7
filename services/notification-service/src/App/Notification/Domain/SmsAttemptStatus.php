<?php
declare(strict_types=1);

namespace App\Notification\Domain;

enum SmsAttemptStatus: string
{
    case Reserved = 'reserved';
    case Dispatching = 'dispatching';
    case Accepted = 'accepted';
    case Unknown = 'unknown';
    case Rejected = 'rejected';
    case Delivered = 'delivered';
    case Undeliverable = 'undeliverable';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Reserved => $next === self::Dispatching,
            self::Dispatching => in_array($next, [self::Accepted, self::Unknown, self::Rejected], true),
            self::Unknown => in_array($next, [self::Accepted, self::Rejected, self::Delivered, self::Undeliverable], true),
            self::Accepted => in_array($next, [self::Delivered, self::Undeliverable], true),
            default => false,
        };
    }

    public function requiresReference(): bool
    {
        return in_array($this, [self::Accepted, self::Delivered, self::Undeliverable], true);
    }
}
