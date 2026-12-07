<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

use Psr\Log\LoggerInterface;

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

        $context = [
            'id' => $job['id'],
            'channel' => $job['channel'],
            'attempt' => $job['attempts'],
        ];

        try {
            $notification = QueuedNotificationDecoder::decode($job['channel'], $job['payload']);
        } catch (\InvalidArgumentException $error) {
            $this->logger->warning('Invalid queued notification', $context + ['failure_category' => 'invalid_payload']);
            $this->queue->finish($job, false, true);
            return true;
        }

        try {
            $allowed = $this->consent->allowed($notification, $job['id']);
            if ($allowed) {
                $this->transports->get($notification->channel())->send($notification, $job['id']);
            }
        } catch (\Throwable $error) {
            $this->logger->warning('Notification delivery failed', $context + [
                'failure_category' => 'delivery_error',
                'exception_type' => $error::class,
            ]);
            $this->queue->finish($job, false);
            return true;
        }

        if (!$allowed) {
            $this->logger->info('Notification delivery denied', $context + ['failure_category' => 'consent_denied']);
            $this->queue->finish($job, false, true);
            return true;
        }

        $this->queue->finish($job, true);
        return true;
    }
}
