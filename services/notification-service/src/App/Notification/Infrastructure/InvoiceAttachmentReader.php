<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

use Ramsey\Uuid\Uuid;

final readonly class InvoiceAttachmentReader
{
    private const MAX_BYTES = 10 * 1024 * 1024;

    public function __construct(
        private string $endpoint,
        private string $bucket,
        private string $region,
        private string $accessKey,
        private string $secretKey,
    ) {
    }

    public function read(string $id, string $checksum): string
    {
        if (!Uuid::isValid($id) || !preg_match('/^[a-f0-9]{64}$/D', $checksum)) {
            throw new \InvalidArgumentException('Invalid invoice attachment reference');
        }
        $parts = parse_url($this->endpoint);
        if (!is_array($parts) || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])
            || $this->bucket === '' || $this->region === ''
            || $this->accessKey === '' || $this->secretKey === ''
            || !defined('CURLOPT_AWS_SIGV4')) {
            throw new \RuntimeException('Invoice attachment storage not configured');
        }

        $curl = curl_init(rtrim($this->endpoint, '/') . '/' . rawurlencode($this->bucket) . '/invoices/' . rawurlencode($id) . '.pdf');
        if ($curl === false) {
            throw new \RuntimeException('Invoice attachment connection unavailable');
        }

        $pdf = '';
        try {
            $options = [
                CURLOPT_AWS_SIGV4 => 'aws:amz:' . $this->region . ':s3',
                CURLOPT_USERPWD => $this->accessKey . ':' . $this->secretKey,
                CURLOPT_HTTPHEADER => ['x-amz-content-sha256: ' . hash('sha256', '')],
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_MAXFILESIZE => self::MAX_BYTES,
                CURLOPT_WRITEFUNCTION => static function (\CurlHandle $handle, string $chunk) use (&$pdf): int {
                    if (strlen($pdf) + strlen($chunk) > self::MAX_BYTES) {
                        return 0;
                    }
                    $pdf .= $chunk;
                    return strlen($chunk);
                },
            ];

            if (!curl_setopt_array($curl, $options) || curl_exec($curl) === false
                || curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 200) {
                throw new \RuntimeException('Invoice attachment unavailable');
            }

            self::validateContent($pdf, $checksum);
            return $pdf;
        } finally {
            curl_close($curl);
        }
    }

    public static function validateContent(string $pdf, string $checksum): void
    {
        if (strlen($pdf) > self::MAX_BYTES || !str_starts_with($pdf, '%PDF-')
            || !hash_equals($checksum, hash('sha256', $pdf))) {
            throw new \RuntimeException('Invoice attachment invalid');
        }
    }
}
