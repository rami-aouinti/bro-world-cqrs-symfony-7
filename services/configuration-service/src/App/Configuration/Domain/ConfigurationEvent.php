<?php
declare(strict_types=1);

namespace App\Configuration\Domain;

final readonly class ConfigurationEvent
{
    public function __construct(
        public int $version,
        public ConfigurationEventType $type,
        public array $settings,
        public string $actor,
        public string $recordedAt,
        public ?int $sourceVersion = null,
    ) {}
}
