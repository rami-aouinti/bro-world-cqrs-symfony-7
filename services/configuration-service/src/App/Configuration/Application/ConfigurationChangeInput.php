<?php
declare(strict_types=1);

namespace App\Configuration\Application;

final readonly class ConfigurationChangeInput
{
    public function __construct(public int $version, public ?array $settings) {}

    public static function fromArray(array $data, bool $settingsRequired): self
    {
        $settings = $data['settings'] ?? null;
        if (!is_int($data['version'] ?? null) || $data['version'] < 1 ||
            ($settingsRequired && !is_array($settings))) {
            throw new \InvalidArgumentException('Valid configuration version and settings required.');
        }

        return new self($data['version'], $settingsRequired ? $settings : null);
    }
}
