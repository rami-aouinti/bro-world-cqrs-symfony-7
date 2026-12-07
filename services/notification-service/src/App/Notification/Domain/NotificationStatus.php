<?php

declare(strict_types=1);

namespace App\Notification\Domain;

enum NotificationStatus: string
{
    case Queued = 'queued';
    case Processing = 'processing';
    case Sent = 'sent';
    case Failed = 'failed';

    public function isTerminal(): bool
    {
        return $this === self::Sent || $this === self::Failed;
    }
}
