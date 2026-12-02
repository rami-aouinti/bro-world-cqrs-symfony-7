<?php
declare(strict_types=1);

namespace App\Configuration\Application;

final readonly class GetShopConfiguration
{
    public function __construct(public bool $admin = false) {}
}
