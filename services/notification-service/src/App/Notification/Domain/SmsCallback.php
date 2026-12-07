<?php
declare(strict_types=1);

namespace App\Notification\Domain;

final readonly class SmsCallback
{
    public function __construct(
        public string $provider,
        public string $reference,
        public SmsSegmentOutcome $outcome,
    ) {
        if (!in_array($provider, ['twilio', 'vonage'], true)
            || !preg_match('/^[A-Za-z0-9._:-]{1,191}$/D', $reference)
            || $outcome === SmsSegmentOutcome::Accepted) {
            throw new \InvalidArgumentException('Invalid terminal SMS callback');
        }
    }
}
