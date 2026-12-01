<?php
declare(strict_types=1);
namespace App\Payment\Messaging;

use Ramsey\Uuid\Uuid;
final class EventValidator
{
    public static function validate(array $p): void
    {
        if (!is_string($p['event_id'] ?? null) || !Uuid::isValid($p['event_id'])
            || !is_string($p['order_id'] ?? null) || !Uuid::isValid($p['order_id'])
            || !is_int($p['cents'] ?? null) || $p['cents'] < 0
            || !in_array($p['currency'] ?? null,['EUR','USD','GBP'],true)
            || !in_array($p['status'] ?? null,['authorized','declined','captured','cancelled','partially_refunded','refunded'],true)
            || ($p['version'] ?? null) !== 1
            || !is_int($p['aggregate_version'] ?? null) || $p['aggregate_version'] < 1
            || !is_string($p['occurred_at'] ?? null)) throw new \InvalidArgumentException('Invalid event payload');
    }
}
