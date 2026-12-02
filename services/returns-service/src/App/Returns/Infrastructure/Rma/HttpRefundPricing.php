<?php

declare(strict_types=1);

namespace App\Returns\Infrastructure\Rma;

use App\Returns\Application\Rma\AllocateRefund;
use App\Returns\Application\Rma\OrderUnavailable;
use App\Returns\Application\Rma\RefundPricing;
use Ramsey\Uuid\Uuid;

final class HttpRefundPricing implements RefundPricing
{
    public function allocation(string $returnId, string $orderId, string $authorization): AllocateRefund
    {
        if (!Uuid::isValid($orderId) || !preg_match('/^Bearer [^\s]+$/iD', $authorization)) {
            throw new \InvalidArgumentException('Invalid refund pricing request.');
        }

        $order = $this->get('http://order-service:8080/api/orders/admin/'.$orderId, $authorization);
        $payment = $this->get('http://payment-service:8080/api/payments/admin/'.$orderId, $authorization);
        if (($order['id'] ?? null) !== $orderId || ($payment['order_id'] ?? null) !== $orderId
            || !is_array($order['items'] ?? null) || !is_string($order['currency'] ?? null)
            || !preg_match('/^[A-Z]{3}$/D', $order['currency'])
        ) {
            throw new OrderUnavailable('Invalid refund pricing data.');
        }

        $captured = filter_var($payment['captured_cents'] ?? null, FILTER_VALIDATE_INT);
        $total = filter_var($order['cents'] ?? null, FILTER_VALIDATE_INT);
        if (($order['status'] ?? null) !== 'paid' || $captured === false || $captured < 1
            || $total !== $captured || $order['currency'] !== ($payment['currency'] ?? null)
        ) {
            throw new \DomainException('Order total and captured payment do not match.');
        }

        $lines = [];
        foreach ($order['items'] as $line) {
            $id = $line['id'] ?? null;
            $unitCents = $line['cents'] ?? null;
            $quantity = $line['quantity'] ?? null;
            if (!is_string($id) || !Uuid::isValid($id) || isset($lines[strtolower($id)])
                || !is_int($unitCents) || $unitCents < 0 || !is_int($quantity) || $quantity < 1
            ) {
                throw new OrderUnavailable('Invalid original order line.');
            }
            $lines[strtolower($id)] = ['unit_cents' => $unitCents, 'quantity' => $quantity];
        }

        return new AllocateRefund($returnId, $orderId, $captured, $order['currency'], $lines);
    }

    /** @return array<string, mixed> */
    private function get(string $url, string $authorization): array
    {
        $curl = curl_init($url);
        if ($curl === false) {
            throw new OrderUnavailable('Pricing service unavailable.');
        }

        curl_setopt_array($curl, [
            CURLOPT_HTTPHEADER => ['Authorization: '.$authorization, 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 1000,
            CURLOPT_TIMEOUT_MS => 3000,
        ]);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($status === 404) {
            throw new \DomainException('The original order or payment could not be found.');
        }
        $data = is_string($body) ? json_decode($body, true) : null;
        if ($status !== 200 || !is_array($data)) {
            throw new OrderUnavailable('Pricing service unavailable.');
        }

        return $data;
    }
}
