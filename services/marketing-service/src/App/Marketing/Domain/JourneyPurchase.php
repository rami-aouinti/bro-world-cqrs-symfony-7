<?php

declare(strict_types=1);

namespace App\Marketing\Domain;

use App\Shared\Contract\Commerce\CustomerPurchaseRecorded;

final readonly class JourneyPurchase
{
    private function __construct(public string $orderId, public string $fingerprint, public string $paidAt)
    {
    }

    public static function fromEvent(CustomerPurchaseRecorded $event): self
    {
        $id = Campaign::uuid($event->orderId);
        if (!preg_match('/^[a-f0-9]{64}$/D', $event->ownerHash)
            || !in_array($event->currency, ['EUR', 'USD', 'GBP'], true)
            || $event->amountMinor < 0) {
            throw new \InvalidArgumentException('Invalid purchase journey event');
        }
        $paid = self::date($event->paidAt);
        $created = self::date($event->createdAt);
        if ($paid < $created) {
            throw new \InvalidArgumentException('Purchase paid before creation');
        }

        $timestamp = $paid->format('Y-m-d H:i:s.u');
        // Keep only a digest of the commercial attributes; never store the owner hash or items.
        $fingerprint = hash('sha256', json_encode([
            $id, $event->ownerHash, $event->currency, $event->amountMinor,
            $created->format('Y-m-d H:i:s.u'), $timestamp,
        ], JSON_THROW_ON_ERROR));

        return new self($id, $fingerprint, $timestamp);
    }

    private static function date(string $value): \DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})?$/D', $value)) {
            throw new \InvalidArgumentException('Invalid purchase date');
        }
        $date = new \DateTimeImmutable($value, new \DateTimeZone('UTC'));
        $errors = \DateTimeImmutable::getLastErrors();
        if ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
            throw new \InvalidArgumentException('Invalid purchase date');
        }

        return $date->setTimezone(new \DateTimeZone('UTC'));
    }
}
