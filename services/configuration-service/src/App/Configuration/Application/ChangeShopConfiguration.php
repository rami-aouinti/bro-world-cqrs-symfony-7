<?php
declare(strict_types=1);

namespace App\Configuration\Application;

use App\Configuration\Domain\ConfigurationEventType;

final readonly class ChangeShopConfiguration
{
    public function __construct(
        public ConfigurationEventType $type,
        public int $version,
        public string $actor,
        public ?array $settings = null,
        public ?int $sourceVersion = null,
    ) {}
}
