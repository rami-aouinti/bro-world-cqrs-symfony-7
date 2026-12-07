<?php

declare(strict_types=1);

namespace App\Notification\Domain;

final readonly class SmsNotification implements Notification
{
    public function __construct(public string $recipient, public string $subject, public string $body, public SmsDeliveryMode $mode = SmsDeliveryMode::Sandbox)
    {
        if (!preg_match('/^\+[1-9][0-9]{1,14}$/D', $recipient)
            || !mb_check_encoding($body, 'UTF-8') || trim($body) === ''
            || mb_strlen($body) > 480 || trim($subject) === '' || mb_strlen($subject) > 180) {
            throw new \InvalidArgumentException('Invalid SMS notification');
        }
    }

    public function channel(): string { return NotificationChannel::Sms->value; }

    public function payload(): array
    {
        return ['recipient'=>$this->recipient,'subject'=>$this->subject,'body'=>$this->body];
    }
}
