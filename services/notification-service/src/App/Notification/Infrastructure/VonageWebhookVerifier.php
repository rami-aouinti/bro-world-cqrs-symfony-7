<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

final readonly class VonageWebhookVerifier
{
    public function __construct(#[\SensitiveParameter] private string $secret)
    {
    }

    /** @param array<string,string> $params Strictly parsed single parameter source. */
    public function valid(array $params, int $now): bool
    {
        $signature = $params['sig'] ?? null;
        $timestamp = $params['timestamp'] ?? null;
        if ($this->secret === '' || count($params) > 100
            || !is_string($signature) || !preg_match('/^[a-fA-F0-9]{64}$/D', $signature)
            || !is_string($timestamp) || !preg_match('/^[0-9]{1,10}$/D', $timestamp)
            || abs($now - (int) $timestamp) > 300) {
            return false;
        }
        unset($params['sig']);
        ksort($params, SORT_STRING);
        $data = '';
        foreach ($params as $key => $value) {
            if (!is_string($key) || !preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,63}$/D', $key)
                || !is_string($value) || strlen($value) > 4096) {
                return false;
            }
            $data .= '&'.$key.'='.str_replace(['&', '='], '_', $value);
        }

        return hash_equals(hash_hmac('sha256', $data, $this->secret), strtolower($signature));
    }
}
