<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

final class CurlSmsHttpClient implements SmsHttpClient
{
    public function post(string $url, array $fields, ?string $basicAuth = null): array
    {
        $curl = curl_init($url);
        if ($curl === false) {
            throw new SmsProviderException(false);
        }
        try {
            $body = '';
            $options = [
                CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>http_build_query($fields),
                CURLOPT_HTTPHEADER=>['Accept: application/json','Content-Type: application/x-www-form-urlencoded'],
                CURLOPT_CONNECTTIMEOUT=>3, CURLOPT_TIMEOUT=>10, CURLOPT_FOLLOWLOCATION=>false,
                CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS, CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2,
                CURLOPT_WRITEFUNCTION=>static function ($handle, string $chunk) use (&$body): int {
                    if (strlen($body)+strlen($chunk)>65536) { return 0; }
                    $body .= $chunk;
                    return strlen($chunk);
                },
            ];
            if ($basicAuth !== null) {
                $options[CURLOPT_HTTPAUTH] = CURLAUTH_BASIC;
                $options[CURLOPT_USERPWD] = $basicAuth;
            }
            curl_setopt_array($curl,$options);
            if (curl_exec($curl) === false) {
                throw new SmsProviderException(false,true);
            }
            $status = (int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
            $decoded = json_decode($body,true);
            return ['status'=>$status,'body'=>is_array($decoded)?$decoded:[]];
        } finally {
            curl_close($curl);
        }
    }
}
