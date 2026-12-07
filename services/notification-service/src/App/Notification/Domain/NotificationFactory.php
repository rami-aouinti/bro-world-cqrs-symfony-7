<?php

declare(strict_types=1);

namespace App\Notification\Domain;

final class NotificationFactory
{
    public static function create(array $data, bool $trustedQueue = false, bool $smsEnabled = false): Notification
    {
        foreach (['channel','recipient','subject','body'] as $field) {
            if (!is_string($data[$field] ?? null)) {
                throw new \InvalidArgumentException('Invalid '.$field);
            }
        }
        $channel = NotificationChannel::tryFrom($data['channel']);
        if ($channel === null || (!$channel->isActive() && !($channel === NotificationChannel::Sms && ($trustedQueue || $smsEnabled)))) {
            throw new \InvalidArgumentException('Unsupported channel');
        }
        // Delivery mode is server-owned; the public factory only creates sandbox SMS.
        if (array_key_exists('delivery_mode',$data)) {
            throw new \InvalidArgumentException('Delivery mode is internal');
        }
        $emailFields = ['newsletter_delivery_id','cart_recovery_id','html'];
        $invoiceFields = ['invoice_id','sha256','invoice_number'];
        foreach (array_merge($emailFields,$invoiceFields) as $field) {
            if (!array_key_exists($field,$data)) {
                continue;
            }
            if ($channel !== NotificationChannel::Email || !is_string($data[$field])) {
                throw new \InvalidArgumentException('Invalid '.$field);
            }
            if (!$trustedQueue && in_array($field,$invoiceFields,true)) {
                throw new \InvalidArgumentException('Invoice metadata is internal');
            }
        }
        return match ($channel) {
            NotificationChannel::Email => new EmailNotification(
                $data['recipient'], $data['subject'], $data['body'],
                $data['invoice_id'] ?? null, $data['sha256'] ?? null,
                $data['invoice_number'] ?? null, $data['newsletter_delivery_id'] ?? null,
                $data['html'] ?? null, $data['cart_recovery_id'] ?? null
            ),
            NotificationChannel::Push => new PushNotification($data['recipient'],$data['subject'],$data['body']),
            NotificationChannel::Sms => new SmsNotification($data['recipient'],$data['subject'],$data['body']),
            default => throw new \InvalidArgumentException('Unsupported channel'),
        };
    }
}
