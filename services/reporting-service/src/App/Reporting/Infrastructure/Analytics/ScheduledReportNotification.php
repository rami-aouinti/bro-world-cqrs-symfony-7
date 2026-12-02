<?php

declare(strict_types=1);

namespace App\Reporting\Infrastructure\Analytics;

use Ramsey\Uuid\Uuid;

final readonly class ScheduledReportNotification
{
    public function __construct(
        private string $recipient,
        private string $adminUrl,
        private string $notificationUrl,
        private string $tokenUrl,
        private string $clientId,
        private string $clientSecret,
    ) {}

    public function send(string $path): void
    {
        if ($this->recipient === '') {
            return;
        }
        if (!filter_var($this->recipient, FILTER_VALIDATE_EMAIL)
            || !filter_var($this->adminUrl, FILTER_VALIDATE_URL)
            || $this->clientId === '' || $this->clientSecret === ''
            || $this->tokenUrl === '' || $this->notificationUrl === '') {
            throw new \RuntimeException('Scheduled report notification configuration is incomplete.');
        }

        $name = basename($path);
        $id = Uuid::uuid5(Uuid::NAMESPACE_URL, 'reporting:'.$name.':'.$this->recipient)->toString();
        $marker = $path.'.'.$id.'.queued';
        if (is_file($marker)) {
            return;
        }

        $token = json_decode($this->request(
            $this->tokenUrl,
            'POST',
            http_build_query(['grant_type' => 'client_credentials']),
            ['Content-Type: application/x-www-form-urlencoded'],
            $this->clientId.':'.$this->clientSecret,
        ), true, 16, JSON_THROW_ON_ERROR);
        if (!is_string($token['access_token'] ?? null) || strpbrk($token['access_token'], "\r\n") !== false) {
            throw new \RuntimeException('Could not authenticate report delivery.');
        }

        $this->request(
            rtrim($this->notificationUrl, '/').'/api/notifications/'.$id,
            'PUT',
            json_encode([
                'channel' => 'email',
                'recipient' => $this->recipient,
                'subject' => 'Reporting archive '.$name,
                'body' => 'Download the scheduled report using a platform administrator account:'."\n".
                    rtrim($this->adminUrl, '/').'/admin/reporting?archive='.rawurlencode($name),
            ], JSON_THROW_ON_ERROR),
            ['Content-Type: application/json', 'Authorization: Bearer '.$token['access_token']],
        );
        if (file_put_contents($marker, 'queued') === false) {
            throw new \RuntimeException('Could not record report delivery.');
        }
    }

    private function request(string $url, string $method, string $body, array $headers, ?string $credentials = null): string
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        if ($credentials !== null) {
            curl_setopt($curl, CURLOPT_USERPWD, $credentials);
        }

        $response = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if (!is_string($response) || $status < 200 || $status >= 300) {
            throw new \RuntimeException('Scheduled report delivery request failed (HTTP '.$status.').');
        }

        return $response;
    }
}
