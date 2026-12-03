<?php
declare(strict_types=1);

namespace App\Catalog\Infrastructure\Export;

use Ramsey\Uuid\Uuid;

/** Private bucket; all object operations are signed and performed by the backend. */
final class S3CatalogExportStorage
{
    private const MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    private const MAX_BYTES = 8 * 1024 * 1024;

    private function request(string $method, ?string $id = null, string $data = ''): array
    {
        $endpoint = rtrim((string)getenv('CATALOG_S3_ENDPOINT'), '/');
        $access = (string)getenv('CATALOG_S3_ACCESS_KEY');
        $secret = (string)getenv('CATALOG_S3_SECRET_KEY');
        if (!$endpoint || !$access || !$secret || !defined('CURLOPT_AWS_SIGV4')) {
            throw new \RuntimeException('Export storage not configured');
        }
        if ($id !== null && !Uuid::isValid($id)) {
            throw new \InvalidArgumentException('Invalid export object ID');
        }
        $url = $endpoint.'/catalog-exports'.($id === null ? '' : '/'.rawurlencode(strtolower($id)).'.xlsx');
        $ch = curl_init($url);
        $options = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_AWS_SIGV4 => 'aws:amz:us-east-1:s3',
            CURLOPT_USERPWD => $access.':'.$secret,
            CURLOPT_HTTPHEADER => [
                'Content-Type: '.($id !== null ? self::MIME : 'application/octet-stream'),
                'x-amz-content-sha256: '.hash('sha256', $data)
            ],
            CURLOPT_MAXFILESIZE => self::MAX_BYTES
        ];
        if ($method === 'PUT') { $options[CURLOPT_POSTFIELDS] = $data; }
        curl_setopt_array($ch, $options);
        $body = curl_exec($ch);
        if (!is_string($body)) { throw new \RuntimeException('Export storage transport failed'); }
        return [(int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE), $body];
    }

    public function put(string $id, string $bytes): void
    {
        if (strlen($bytes) > self::MAX_BYTES || !str_starts_with($bytes, "PK\x03\x04")) {
            throw new \InvalidArgumentException('Invalid workbook');
        }
        [$status] = $this->request('PUT', $id, $bytes);
        if ($status === 404) {
            [$created, $body] = $this->request('PUT');
            if ($created !== 200 && !($created === 409 && str_contains($body, '<Code>BucketAlreadyOwnedByYou</Code>'))) {
                throw new \RuntimeException('Cannot initialize export bucket: HTTP '.$created);
            }
            [$status] = $this->request('PUT', $id, $bytes);
        }
        if ($status !== 200) { throw new \RuntimeException('Export upload failed: HTTP '.$status); }
    }

    public function get(string $id): string
    {
        [$status, $bytes] = $this->request('GET', $id);
        if ($status !== 200 || strlen($bytes) > self::MAX_BYTES || !str_starts_with($bytes, "PK\x03\x04")) {
            throw new \RuntimeException('Export download failed: HTTP '.$status);
        }
        return $bytes;
    }

    public function delete(string $id): void
    {
        [$status] = $this->request('DELETE', $id);
        if (!in_array($status, [200, 204, 404], true)) {
            throw new \RuntimeException('Export deletion failed: HTTP '.$status);
        }
    }
}
