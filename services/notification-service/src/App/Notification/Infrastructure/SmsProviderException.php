<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

final class SmsProviderException extends \RuntimeException
{
    public function __construct(public readonly bool $retryable, public readonly bool $ambiguous = false)
    {
        parent::__construct('SMS provider request failed');
    }
}
