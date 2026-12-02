<?php

declare(strict_types=1);

namespace App\Returns\Infrastructure\Rma;

use App\Returns\Application\Rma\OrderUnavailable;
use Ramsey\Uuid\Uuid;

final class HttpPaymentRefund
{
    public function refund(string $orderId, string $returnId, int $cents, string $authorization): int
    {
        if (!Uuid::isValid($orderId) || !preg_match('/^Bearer [^\s]+$/iD', $authorization)) {
            throw new \InvalidArgumentException('Invalid refund request.');
        }

        $key = Uuid::uuid5(Uuid::NAMESPACE_URL, 'bro-world:returns:refund:'.$returnId)->toString();
        $curl = curl_init('http://payment-service:8080/api/payments/admin/'.$orderId.'/refund');
        if ($curl === false) {
            throw new OrderUnavailable('Payment unavailable.');
        }

        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(['cents' => $cents], JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => [
                'Authorization: '.$authorization,
                'Idempotency-Key: '.$key,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 1000,
            CURLOPT_TIMEOUT_MS => 5000,
        ]);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        if ($status === 404 || $status === 409) {
            throw new \DomainException('Payment could not apply the allocated refund.');
        }

        $data = is_string($body) ? json_decode($body, true) : null;
        if ($status !== 200 || ($data['order_id'] ?? null) !== $orderId
            || !in_array($data['status'] ?? null, ['partially_refunded', 'refunded'], true)
            || !is_int($data['refunded_cents'] ?? null) || $data['refunded_cents'] < $cents
            || !is_int($data['version'] ?? null) || $data['version'] < 1
        ) {
            throw new OrderUnavailable('Payment confirmation unavailable.');
        }

        return $data['version'];
    }
}
