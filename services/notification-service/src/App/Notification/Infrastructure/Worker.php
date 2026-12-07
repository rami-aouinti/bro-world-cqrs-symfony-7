<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

use Psr\Log\LoggerInterface;
use App\Notification\Domain\FailureCategory;

final readonly class Worker
{
    public function __construct(
        private Queue $queue,
        private TransportRegistry $transports,
        private LoggerInterface $logger,
        private DeliveryConsent $consent,
    ) {
    }

    public function once(): bool
    {
        $job = $this->queue->claim();
        if ($job === null) {
            return false;
        }

        $started = hrtime(true);
        $elapsed = static fn (): int => (int) min(4294967295, max(0, (hrtime(true) - $started) / 1000000));
        $context = [
            'id' => $job['id'],
            'channel' => $job['channel'],
            'attempt' => $job['attempts'],
        ];

        // Never dispatch an unrecognized or live SMS row via the sandbox provider.
        if ($job['channel'] === 'sms' && ($job['delivery_mode'] ?? null) !== 'sandbox') {
            $this->queue->finish($job,false,true,FailureCategory::DeliveryModeBlocked,$elapsed());
            return true;
        }

        try {
            $notification = QueuedNotificationDecoder::decode($job['channel'], $job['payload']);
        } catch (\InvalidArgumentException $error) {
            $this->logger->warning('Invalid queued notification', $context + ['failure_category' => 'invalid_payload']);
            $this->queue->finish($job, false, true, FailureCategory::InvalidPayload, $elapsed());
            return true;
        }

        $failure = FailureCategory::ConsentUnavailable;
        try {
            $allowed = $this->consent->allowed($notification, $job['id']);
            if ($allowed) {
                $failure = FailureCategory::DeliveryError;
                $this->transports->get($notification->channel())->send($notification, $job['id']);
            }
        } catch (SmsProviderException $error) {
            $category = $error->ambiguous ? FailureCategory::ProviderOutcomeUnknown : FailureCategory::ProviderRejected;
            $this->logger->warning('SMS provider request failed', $context + ['failure_category'=>$category->value]);
            $this->queue->finish($job,false,!$error->retryable,$category,$elapsed());
            return true;
        } catch (\Throwable $error) {
            $this->logger->warning('Notification delivery failed', $context + [
                'failure_category' => $failure->value,
                'exception_type' => $error::class,
            ]);
            $this->queue->finish($job, false, false, $failure, $elapsed());
            return true;
        }

        if (!$allowed) {
            $this->logger->info('Notification delivery denied', $context + ['failure_category' => 'consent_denied']);
            $this->queue->finish($job, false, true, FailureCategory::ConsentDenied, $elapsed());
            return true;
        }

        $this->queue->finish($job, true, false, null, $elapsed());
        return true;
    }
}
