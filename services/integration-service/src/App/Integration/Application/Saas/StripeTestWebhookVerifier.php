<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

final readonly class StripeTestWebhookVerifier
{
    public function __construct(#[\SensitiveParameter] private string $endpointSecret)
    {
        if (!preg_match('/^whsec_[A-Za-z0-9_]+$/D', $endpointSecret)) {
            throw new \InvalidArgumentException('Invalid webhook endpoint secret.');
        }
    }

    /** Verify original request bytes before parsing. The clock is server-controlled. */
    public function verify(string $body, string $header, \DateTimeImmutable $now): array
    {
        if ($body === '' || strlen($body) > 1048576 || strlen($header) > 8192) {
            throw new \InvalidArgumentException('Invalid webhook request.');
        }
        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            $pair = explode('=', trim($part), 2);
            if (count($pair) !== 2) {
                continue;
            }
            [$key, $value] = $pair;
            if ($key === 't') {
                if ($timestamp !== null || !preg_match('/^[0-9]{1,10}$/D', $value)) {
                    throw new \InvalidArgumentException('Invalid webhook timestamp.');
                }
                $timestamp = $value;
            } elseif ($key === 'v1' && preg_match('/^[a-f0-9]{64}$/D', $value)) {
                $signatures[] = $value;
            }
        }
        if ($timestamp === null || abs($now->getTimestamp() - (int) $timestamp) > 300 || $signatures === []) {
            throw new \InvalidArgumentException('Invalid or expired webhook signature.');
        }
        $expected = hash_hmac('sha256', $timestamp.'.'.$body, $this->endpointSecret);
        $valid = false;
        foreach ($signatures as $signature) {
            $valid = hash_equals($expected, $signature) || $valid;
        }
        if (!$valid) {
            throw new \InvalidArgumentException('Invalid webhook signature.');
        }
        $event = json_decode($body, true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($event) || ($event['object'] ?? null) !== 'event'
            || ($event['livemode'] ?? null) !== false
            || !is_string($event['id'] ?? null) || !preg_match('/^evt_[A-Za-z0-9_]{1,187}$/D', $event['id'])
            || !is_string($event['type'] ?? null) || !preg_match('/^[a-z][a-z0-9_.]{0,127}$/D', $event['type'])
            || !is_array($event['data']['object'] ?? null)
            || isset($event['account']) || isset($event['context'])) {
            throw new \InvalidArgumentException('Unexpected Stripe test event.');
        }
        return $event;
    }

    public function __debugInfo(): array
    {
        return ['endpointSecret' => '[redacted]'];
    }
}
