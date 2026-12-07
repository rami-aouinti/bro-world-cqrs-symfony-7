<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

final readonly class TwilioWebhookVerifier
{
    public function __construct(#[\SensitiveParameter] private string $token, private string $callbackUrl)
    {
    }

    /** @param array<string,string> $form Already strictly parsed, without duplicate keys. */
    public function valid(string $url, array $form, string $signature): bool
    {
        if ($this->token === '' || !str_starts_with($this->callbackUrl, 'https://')
            || $url !== $this->callbackUrl || count($form) > 100
            || !preg_match('/^[A-Za-z0-9+\/]{27}=$/D', $signature)) {
            return false;
        }
        ksort($form, SORT_STRING);
        $data = $url;
        foreach ($form as $key => $value) {
            if (!is_string($key) || !preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/D', $key)
                || !is_string($value) || strlen($value) > 4096) {
                return false;
            }
            $data .= $key.$value;
        }

        return hash_equals(base64_encode(hash_hmac('sha1', $data, $this->token, true)), $signature);
    }
}
