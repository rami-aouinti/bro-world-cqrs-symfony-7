<?php

declare(strict_types=1);

namespace App\Payment\Messaging;

use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Envelope;

final class PaymentOutboxMessage
{
    public static function fromRow(array $row): Envelope
    {
        $payload = json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR);
        $payload['aggregate_version'] ??= 1;
        EventValidator::validate($payload);

        if ($row['event_type'] !== 'payment.'.$payload['status'].'.v1' || $row['event_id'] !== $payload['event_id']) {
            throw new \UnexpectedValueException('Outbox envelope mismatch');
        }

        return new Envelope(new PaymentEvent($payload), [
            new AmqpStamp($row['event_type'], AMQP_NOPARAM, ['delivery_mode' => 2, 'message_id' => $row['event_id']]),
        ]);
    }
}
