<?php

declare(strict_types=1);

namespace App\Reporting\Domain;

use Ramsey\Uuid\Uuid;

final readonly class PaymentMovement
{
    private function __construct(
        public string $eventId,
        public string $orderId,
        public int $aggregateVersion,
        public PaymentMovementStatus $status,
        public int $amountMinor,
        public string $currency,
        public \DateTimeImmutable $occurredAt,
    ) {}

    public static function fromPayload(array $payload): self
    {
        $eventId = $payload['event_id'] ?? null;
        $orderId = $payload['order_id'] ?? null;
        $aggregateVersion = $payload['aggregate_version'] ?? null;
        $amount = $payload['cents'] ?? null;
        $currency = $payload['currency'] ?? null;
        $occurredAt = $payload['occurred_at'] ?? null;

        $statusValue = $payload['status'] ?? null;
        $status = is_string($statusValue) ? PaymentMovementStatus::tryFrom($statusValue) : null;

        if (($payload['version'] ?? null) !== 1 || $status === null
            || !is_string($eventId) || !Uuid::isValid($eventId)
            || !is_string($orderId) || !Uuid::isValid($orderId)
            || !is_int($aggregateVersion) || $aggregateVersion < 1
            || !is_int($amount) || $amount < 0 || ($status->isRefund() && $amount === 0)
            || !in_array($currency, ['EUR', 'GBP', 'USD'], true)
            || !is_string($occurredAt)
            || preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z$/D', $occurredAt) !== 1
            || $occurredAt < '1000-01-01T00:00:00Z') {
            throw new \InvalidArgumentException('Invalid payment movement payload.');
        }

        $timestamp = \DateTimeImmutable::createFromFormat(
            '!Y-m-d\TH:i:s\Z',
            $occurredAt,
            new \DateTimeZone('UTC'),
        );
        if ($timestamp === false || $timestamp->format('Y-m-d\TH:i:s\Z') !== $occurredAt) {
            throw new \InvalidArgumentException('Invalid payment movement timestamp.');
        }

        return new self(strtolower($eventId), strtolower($orderId), $aggregateVersion, $status, $amount, $currency, $timestamp);
    }
}
