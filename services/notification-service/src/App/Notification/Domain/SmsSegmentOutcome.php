<?php
declare(strict_types=1);

namespace App\Notification\Domain;

enum SmsSegmentOutcome: string
{
    case Accepted = 'accepted';
    case Delivered = 'delivered';
    case Undeliverable = 'undeliverable';

    /** @param non-empty-list<self> $segments */
    public static function aggregate(array $segments): SmsAttemptStatus
    {
        if ($segments === []) {
            throw new \InvalidArgumentException('Cannot aggregate an empty SMS segment set');
        }
        // Wait for every segment to settle before reporting a terminal result.
        if (in_array(self::Accepted, $segments, true)) {
            return SmsAttemptStatus::Accepted;
        }

        return in_array(self::Undeliverable, $segments, true)
            ? SmsAttemptStatus::Undeliverable
            : SmsAttemptStatus::Delivered;
    }
}
