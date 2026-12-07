<?php

declare(strict_types=1);

namespace App\Marketing\Domain;

enum CampaignStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Paused = 'paused';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, match ($this) {
            self::Draft => [self::Active, self::Cancelled],
            self::Active => [self::Paused, self::Completed],
            self::Paused => [self::Active, self::Cancelled],
            self::Completed, self::Cancelled => [],
        }, true);
    }
}
