<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

interface SmsHttpClient
{
    /** @return array{status:int,body:array} */
    public function post(string $url, array $fields, ?string $basicAuth = null): array;
}
