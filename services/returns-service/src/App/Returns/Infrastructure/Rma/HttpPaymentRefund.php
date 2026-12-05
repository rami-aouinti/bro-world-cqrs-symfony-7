<?php

declare(strict_types=1);

namespace App\Returns\Infrastructure\Rma;

use App\Returns\Application\Rma\OrderUnavailable;
use App\Returns\Application\Rma\PaymentRefundGateway;
use Ramsey\Uuid\Uuid;

final class HttpPaymentRefund implements PaymentRefundGateway
{
    public function refund(string $orderId, string $operationId, int $cents, string $authorization): int
    {
        if (!Uuid::isValid($orderId) || !Uuid::isValid($operationId) || $cents < 1 || !preg_match('/^Bearer [^\s]+$/iD', $authorization)) {
            throw new \InvalidArgumentException('Invalid refund request.');
        }

        $orderId=strtolower($orderId);
        $secret=getenv('GIFT_CARD_RETURNS_INTERNAL_SECRET')?:'';
        // Never fall back to the fake payment service when tender classification fails.
        if(strlen($secret)<32)throw new OrderUnavailable('Refund routing not configured.');
        $base='http://order-service:8080/api/orders/admin/'.$orderId.'/tender';
        $lookup=curl_init($base);
        if($lookup===false)throw new OrderUnavailable('Order tender unavailable.');
        curl_setopt_array($lookup,[
            CURLOPT_HTTPHEADER=>['Authorization: '.$authorization,'X-Gift-Returns-Secret: '.$secret,'Accept: application/json'],
            CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT_MS=>1000,CURLOPT_TIMEOUT_MS=>5000,CURLOPT_FOLLOWLOCATION=>false,
        ]);
        $raw=curl_exec($lookup);$lookupStatus=curl_getinfo($lookup,CURLINFO_RESPONSE_CODE);curl_close($lookup);
        $tender=is_string($raw)?json_decode($raw,true):null;
        if($lookupStatus!==200||($tender['order_id']??null)!==$orderId)throw new OrderUnavailable('Order tender unavailable.');
        $url=match($tender['kind']??null){
            'legacy'=>'http://payment-service:8080/api/payments/admin/'.$orderId.'/refund',
            'gift_card','mixed_stripe','mixed_paypal'=>$base.'/refund',
            default=>throw new \DomainException('Unsupported refund tender; manual review required.'),
        };
        $curl = curl_init($url);
        if ($curl === false) {
            throw new OrderUnavailable('Payment unavailable.');
        }

        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(['cents' => $cents], JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => [
                'Authorization: '.$authorization,
                ...(in_array($tender['kind']??null,['gift_card','mixed_stripe','mixed_paypal'],true)?['X-Gift-Returns-Secret: '.$secret]:[]),
                'Idempotency-Key: '.$operationId,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 1000,
            CURLOPT_TIMEOUT_MS => in_array($tender['kind']??null,['mixed_stripe','mixed_paypal'],true)?120000:5000,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        curl_close($curl);
        if ($status === 202) throw new OrderUnavailable('Refund pending; retry the same operation.');
        if ($status === 404 || $status === 409) {
            throw new \DomainException('Payment could not apply the allocated refund.');
        }

        $data = is_string($body) ? json_decode($body, true) : null;
        if ($status !== 200 || ($data['order_id'] ?? null) !== $orderId
            || !in_array($data['status'] ?? null, ['partially_refunded', 'refunded'], true)
            || !is_int($data['refunded_cents'] ?? null) || $data['refunded_cents'] < $cents
            || (in_array($tender['kind']??null,['mixed_stripe','mixed_paypal'],true) && (($data['operation_id']??null)!==strtolower($operationId)||($data['operation_cents']??null)!==$cents))
            || !is_int($data['version'] ?? null) || $data['version'] < 1
        ) {
            throw new OrderUnavailable('Payment confirmation unavailable.');
        }

        return $data['version'];
    }
}
