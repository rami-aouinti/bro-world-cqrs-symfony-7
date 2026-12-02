<?php

declare(strict_types=1);

namespace App\Billing\Infrastructure\Document;

use App\Billing\Application\Document\InvoiceDocumentStorage;

final readonly class S3InvoiceDocumentStorage implements InvoiceDocumentStorage
{
    public function __construct(
        private string $endpoint,
        private string $bucket,
        private string $region,
        private string $accessKey,
        private string $secretKey,
    ) {
    }

    public function read(string $id): ?string
    {
        [$status, $body] = $this->request('GET', $id);
        return match ($status) {
            200 => $body,
            404 => null,
            default => throw new \RuntimeException('Invoice archive read failed with HTTP '.$status),
        };
    }

    public function create(string $id, string $pdf): void
    {
        [$status] = $this->request('PUT', $id, $pdf);
        if ($status !== 200 && $status !== 412) {
            throw new \RuntimeException('Invoice archive write failed with HTTP '.$status);
        }
    }

    /** @return array{int, string} */
    private function request(string $method, string $id, ?string $pdf = null): array
    {
        if ($this->endpoint === '' || $this->accessKey === '' || $this->secretKey === ''
            || !defined('CURLOPT_AWS_SIGV4')) {
            throw new \RuntimeException('Invoice archive is not configured');
        }
        $url = rtrim($this->endpoint, '/').'/'.rawurlencode($this->bucket).'/invoices/'.rawurlencode($id).'.pdf';
        $curl = curl_init($url);
        $headers = ['x-amz-content-sha256: '.hash('sha256', $pdf ?? '')];
        if ($pdf !== null) {
            $headers[] = 'Content-Type: application/pdf';
            $headers[] = 'If-None-Match: *';
            curl_setopt($curl, CURLOPT_POSTFIELDS, $pdf);
        }
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_AWS_SIGV4 => 'aws:amz:'.$this->region.':s3',
            CURLOPT_USERPWD => $this->accessKey.':'.$this->secretKey,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_MAXFILESIZE => 10 * 1024 * 1024,
        ]);
        $body = curl_exec($curl);
        if (!is_string($body)) {
            throw new \RuntimeException('Invoice archive transport failed');
        }

        return [(int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $body];
    }
}
