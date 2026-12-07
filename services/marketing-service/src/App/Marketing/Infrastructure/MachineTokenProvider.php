<?php

declare(strict_types=1);

namespace App\Marketing\Infrastructure;

final class MachineTokenProvider
{
    public function token(): string
    {
        $secret = getenv('MARKETING_NEWSLETTER_CLIENT_SECRET');
        $client = $secret ? 'newsletter-marketing' : 'platform-cli';
        $secret = $secret ?: getenv('PLATFORM_CLI_SECRET');
        if (!$secret) {
            throw new \RuntimeException('Machine authentication not configured');
        }

        $curl = curl_init('http://keycloak:8080/realms/bro-world/protocol/openid-connect/token');
        if ($curl === false) {
            throw new \RuntimeException('Machine authentication unavailable');
        }
        try {
            curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query([
                    'grant_type' => 'client_credentials',
                    'client_id' => $client,
                    'client_secret' => $secret,
                ]),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_FOLLOWLOCATION => false,
            ]);
            $raw = curl_exec($curl);
            $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            if (!is_string($raw) || $status < 200 || $status >= 300) {
                throw new \RuntimeException('Machine authentication unavailable');
            }
            $data = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
            $token = is_array($data) ? ($data['access_token'] ?? null) : null;
            if (!is_string($token) || $token === '' || preg_match('/[\r\n]/', $token)) {
                throw new \RuntimeException('Machine authentication unavailable');
            }

            return $token;
        } finally {
            curl_close($curl);
        }
    }
}
