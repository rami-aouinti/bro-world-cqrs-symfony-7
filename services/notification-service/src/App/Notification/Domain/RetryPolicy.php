<?php

declare(strict_types=1);

namespace App\Notification\Domain;

final class RetryPolicy
{
    public const MAX_ATTEMPTS = 5;
    public const LEASE_SECONDS = 90;

    public static function outcome(int $attempt, bool $success, bool $permanentFailure = false): NotificationStatus
    {
        if ($attempt < 1) {
            throw new \InvalidArgumentException('Invalid delivery attempt');
        }

        return match (true) {
            $permanentFailure => NotificationStatus::Failed,
            $success => NotificationStatus::Sent,
            $attempt >= self::MAX_ATTEMPTS => NotificationStatus::Failed,
            default => NotificationStatus::Queued,
        };
    }

    public static function delaySeconds(int $attempt, ?int $jitter = null): int
    {
        if ($attempt < 1) {
            throw new \InvalidArgumentException('Invalid delivery attempt');
        }

        $base = min(300, 10 * (2 ** (min(6, $attempt) - 1)));
        $maximumJitter = intdiv($base, 5);
        $jitter ??= random_int(0, $maximumJitter);
        if ($jitter < 0 || $jitter > $maximumJitter) {
            throw new \InvalidArgumentException('Invalid retry jitter');
        }

        return min(300, $base + $jitter);
    }
}
