<?php
declare(strict_types=1);
namespace App\Payment\Provider;

final class SandboxHttp
{
    public function request(string $url, array $headers, ?string $credentials=null, ?string $body=null): array
    {
        $curl=curl_init($url);
        curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>10,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>$headers,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);
        if ($credentials!==null) curl_setopt($curl,CURLOPT_USERPWD,$credentials);
        if ($body!==null) curl_setopt($curl,CURLOPT_POSTFIELDS,$body);
        $raw=curl_exec($curl);
        $status=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        if (!is_string($raw)||$status<200||$status>=300) throw new \RuntimeException('Provider request failed (HTTP '.$status.')');
        if ($status===204 && $raw==='') return [];
        return json_decode($raw,true,512,JSON_THROW_ON_ERROR);
    }
}
