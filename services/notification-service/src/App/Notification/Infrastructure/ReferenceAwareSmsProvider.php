<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\SmsNotification;

interface ReferenceAwareSmsProvider extends SmsProvider
{
    public function submit(SmsNotification $notification, string $id): SmsProviderAcceptance;
}
