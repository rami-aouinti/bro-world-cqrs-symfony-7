<?php

declare(strict_types=1);

namespace App\Marketing\Infrastructure;

use App\Marketing\Domain\Campaign;

final readonly class NotificationClient
{
    public function __construct(private MachineTokenProvider $tokens)
    {
    }

    /** @return list<string> */
    public function headers(): array
    {
        return ['Content-Type: application/json', 'Authorization: Bearer ' . $this->tokens->token()];
    }

    public function request(string $id, string $method, array $body, array $headers): array
    {
        $id = Campaign::uuid($id);
        if (!in_array($method, ['GET', 'PUT'], true)) {
            throw new \InvalidArgumentException('Unsupported notification method');
        }
        $curl = curl_init('http://notification-service:8080/api/notifications/' . $id);
        if ($curl === false) {
            throw new \RuntimeException('Notification request unavailable');
        }
        try {
            $options = [
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_FOLLOWLOCATION => false,
            ];
            if ($method === 'PUT') {
                $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_THROW_ON_ERROR);
            }
            curl_setopt_array($curl, $options);
            $raw = curl_exec($curl);
            $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            if (!is_string($raw) || $status < 200 || $status >= 300) {
                throw new \RuntimeException('Notification request failed (HTTP ' . $status . ', curl ' . curl_errno($curl) . ')');
            }
            $data = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
            if (!is_array($data)) {
                throw new \RuntimeException('Invalid notification response');
            }

            return $data;
        } finally {
            curl_close($curl);
        }
    }
}
