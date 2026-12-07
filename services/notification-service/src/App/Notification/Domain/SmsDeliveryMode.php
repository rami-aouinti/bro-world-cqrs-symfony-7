<?php

declare(strict_types=1);

namespace App\Notification\Domain;

enum SmsDeliveryMode: string
{
    case Sandbox = 'sandbox';
    case Live = 'live';
}
