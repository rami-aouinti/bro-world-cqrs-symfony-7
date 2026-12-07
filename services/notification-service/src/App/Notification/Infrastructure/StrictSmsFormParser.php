<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

final class StrictSmsFormParser
{
    /** @return array<string,string> */
    public function parse(#[\SensitiveParameter] string $body): array
    {
        if ($body === '' || strlen($body) > 32768 || substr_count($body, '&') >= 100) {
            throw new \InvalidArgumentException('Invalid SMS callback size');
        }
        $result = [];
        foreach (explode('&', $body) as $pair) {
            if (!str_contains($pair, '=') || preg_match('/%(?![0-9a-fA-F]{2})/', $pair)) {
                throw new \InvalidArgumentException('Invalid SMS form encoding');
            }
            [$key, $value] = explode('=', $pair, 2);
            $key = urldecode($key);
            $value = urldecode($value);
            if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,63}$/D', $key)
                || array_key_exists($key, $result)
                || strlen($value) > 4096
                || !mb_check_encoding($value, 'UTF-8')
                || preg_match('/[\x00-\x1f\x7f]/', $value)) {
                throw new \InvalidArgumentException('Invalid SMS form field');
            }
            $result[$key] = $value;
        }

        return $result;
    }
}
