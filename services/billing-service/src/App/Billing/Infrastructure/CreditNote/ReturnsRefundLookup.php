<?php

declare(strict_types=1);

namespace App\Billing\Infrastructure\CreditNote;

use App\Billing\Application\CreditNote\ConfirmedRefund;

final class ReturnsRefundLookup
{
    public function find(string $invoiceId, string $returnId, string $authorization): ConfirmedRefund
    {
        if (!preg_match('/\ABearer [^\s]+\z/i', $authorization)) {
            throw new \InvalidArgumentException('A bearer token is required');
        }

        $curl = curl_init('http://returns-service:8080/api/returns/admin/requests/'.rawurlencode($returnId));
        curl_setopt_array($curl, [
            CURLOPT_HTTPHEADER => ['Authorization: '.$authorization, 'Accept: application/json'],
            CURLOPT_CONNECTTIMEOUT_MS => 1000,
            CURLOPT_TIMEOUT_MS => 5000,
            CURLOPT_RETURNTRANSFER => true,
        ]);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($status === 404) {
            throw new \OutOfBoundsException('Return not found');
        }
        $data = is_string($body) ? json_decode($body, true) : null;
        if ($status !== 200 || !is_array($data) || ($data['id'] ?? null) !== $returnId) {
            throw new \RuntimeException('Refund confirmation temporarily unavailable');
        }
        if (($data['order_id'] ?? null) !== $invoiceId) {
            throw new \DomainException('The return belongs to a different order');
        }

        $allocation = $data['refund_allocation'] ?? null;
        if (!is_array($allocation) || !is_string($allocation['confirmed_at'] ?? null)
            || $allocation['confirmed_at'] === ''
            || !is_int($allocation['payment_version'] ?? null) || $allocation['payment_version'] < 1
            || !is_int($allocation['cents'] ?? null) || $allocation['cents'] < 1
            || !is_string($allocation['currency'] ?? null)
            || !preg_match('/\A[A-Z]{3}\z/', $allocation['currency'])
        ) {
            throw new \DomainException('A confirmed non-zero Payment refund is required');
        }

        return new ConfirmedRefund($returnId, $allocation['cents'], $allocation['currency'], $allocation['payment_version']);
    }
}
