<?php

declare(strict_types=1);

namespace App\Returns\Infrastructure\Rma;

use App\Returns\Application\Rma\OrderEligibility;
use App\Returns\Application\Rma\OrderUnavailable;
use Ramsey\Uuid\Uuid;

final class HttpOrderEligibility implements OrderEligibility
{
    public function quantities(string $orderId, string $authorization): array
    {
        if (!Uuid::isValid($orderId) || !preg_match('/^Bearer [^\s]+$/iD', $authorization)) {
            throw new \InvalidArgumentException('Invalid Order request.');
        }

        $curl = curl_init('http://order-service:8080/api/orders/'.strtolower($orderId).'/return-eligibility');
        if ($curl === false) {
            throw new OrderUnavailable('Order service unavailable.');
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
            throw new \OutOfBoundsException('Order not found.');
        }
        if ($status !== 200 || !is_string($body)) {
            throw new OrderUnavailable('Order service unavailable.');
        }

        $order = json_decode($body, true);
        if (!is_bool($order['eligible'] ?? null) || !is_array($order['lines'] ?? null)) {
            throw new OrderUnavailable('Invalid response from Order.');
        }
        if (!$order['eligible']) {
            throw new \DomainException('Only paid and delivered orders can be returned.');
        }

        $quantities = [];
        foreach ($order['lines'] as $line) {
            $id = $line['id'] ?? null;
            $quantity = $line['quantity'] ?? null;
            if (!is_string($id) || !Uuid::isValid($id) || !is_int($quantity) || $quantity < 1
                || isset($quantities[strtolower($id)])
            ) {
                throw new OrderUnavailable('Invalid order line returned by Order.');
            }
            $quantities[strtolower($id)] = $quantity;
        }

        return $quantities;
    }
}
