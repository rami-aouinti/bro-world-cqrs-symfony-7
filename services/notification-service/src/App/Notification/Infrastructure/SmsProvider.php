<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\SmsNotification;

interface SmsProvider
{
    public function send(SmsNotification $notification, string $id): void;
}
