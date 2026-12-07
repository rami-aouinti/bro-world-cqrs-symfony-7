<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

interface ShopwarePermissionProbe
{
    /** Returns a safe diagnostic status, never a token or product payload. */
    public function probe(string $endpoint,#[\SensitiveParameter] array $credentials): string;
}
