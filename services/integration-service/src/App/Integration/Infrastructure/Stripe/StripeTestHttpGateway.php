<?php
declare(strict_types=1);

namespace App\Integration\Infrastructure\Stripe;

use App\Integration\Application\Saas\{StripeSandboxConfig, StripeTestGateway};

final readonly class StripeTestHttpGateway implements StripeTestGateway
{
    public function __construct(private StripeSandboxConfig $config) {}

    public function createPortal(array $parameters): array
    {
        return $this->request('POST', '/billing_portal/sessions', $parameters);
    }

    public function retrieveSubscription(string $subscriptionId): array
    {
        return $this->request('GET', '/subscriptions/'.$this->identifier($subscriptionId, 'sub_'));
    }

    public function retrievePrice(string $priceId): array
    {
        return $this->request('GET', '/prices/'.$this->identifier($priceId, 'price_'));
    }

    public function retrieveCustomer(string $customerId): array
    {
        return $this->request('GET', '/customers/'.$this->identifier($customerId, 'cus_'));
    }

    public function createCheckout(array $parameters, string $idempotencyKey): array
    {
        if (!preg_match('/^[a-zA-Z0-9_-]{1,255}$/D', $idempotencyKey)) {
            throw new \InvalidArgumentException('Invalid idempotency key.');
        }
        return $this->request('POST', '/checkout/sessions', $parameters, $idempotencyKey);
    }

    public function retrieveCheckout(string $sessionId): array
    {
        return $this->request('GET', '/checkout/sessions/'.$this->identifier($sessionId, 'cs_test_'));
    }

    private function identifier(string $value, string $prefix): string
    {
        if (!str_starts_with($value, $prefix) || !preg_match('/^[A-Za-z0-9_]{1,191}$/D', $value)) {
            throw new \InvalidArgumentException('Invalid Stripe identifier.');
        }
        return $value;
    }

    private function request(string $method, string $path, array $parameters = [], ?string $key = null): array
    {
        $curl = curl_init('https://api.stripe.com/v1'.$path);
        if ($curl === false) {
            throw new \RuntimeException('Stripe transport unavailable.');
        }
        $headers = ['Accept: application/json', 'Stripe-Version: 2024-12-18.acacia'];
        if ($key !== null) {
            $headers[] = 'Idempotency-Key: '.$key;
        }
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_USERPWD => $this->config->secretKey().':',
            CURLOPT_HTTPHEADER => $headers,
        ];
        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
        }
        try {
            if (!curl_setopt_array($curl, $options)) {
                throw new \RuntimeException('Stripe transport configuration failed.');
            }
            $body = curl_exec($curl);
            $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            if (!is_string($body) || $status < 200 || $status >= 300) {
                throw new \RuntimeException('Stripe request failed; reconcile before retrying.');
            }
            $data = json_decode($body, true, 64, JSON_THROW_ON_ERROR);
            if (!is_array($data) || ($data['livemode'] ?? null) !== false) {
                throw new \RuntimeException('Unexpected Stripe environment or response.');
            }
            return $data;
        } finally {
            curl_close($curl);
        }
    }
}
