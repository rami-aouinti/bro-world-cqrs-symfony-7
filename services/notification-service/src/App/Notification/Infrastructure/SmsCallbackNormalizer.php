<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\SmsCallback;
use App\Notification\Domain\SmsSegmentOutcome;

final class SmsCallbackNormalizer
{
    // Call only after provider authentication and account validation.
    /** @param array<string,string> $form */
    public function twilio(array $form): ?SmsCallback
    {
        $outcome = match ($form['MessageStatus'] ?? null) {
            'delivered' => SmsSegmentOutcome::Delivered,
            'failed', 'undelivered' => SmsSegmentOutcome::Undeliverable,
            default => null,
        };

        return $this->callback('twilio', $form['MessageSid'] ?? null, $outcome);
    }

    /** @param array<string,string> $form */
    public function vonage(array $form): ?SmsCallback
    {
        $outcome = match ($form['status'] ?? null) {
            'delivered' => SmsSegmentOutcome::Delivered,
            'failed', 'expired', 'rejected', 'undeliverable' => SmsSegmentOutcome::Undeliverable,
            default => null,
        };

        return $this->callback('vonage', $form['messageId'] ?? null, $outcome);
    }

    private function callback(string $provider, mixed $reference, ?SmsSegmentOutcome $outcome): ?SmsCallback
    {
        if ($outcome === null) {
            return null;
        }
        if (!is_string($reference)) {
            throw new \InvalidArgumentException('Missing provider reference');
        }

        return new SmsCallback($provider, $reference, $outcome);
    }
}
