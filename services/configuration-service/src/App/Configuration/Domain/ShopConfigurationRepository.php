<?php
declare(strict_types=1);

namespace App\Configuration\Domain;

interface ShopConfigurationRepository
{
    /** Run a write while holding the configuration lock through commit. */
    public function write(callable $operation): mixed;

    public function load(): ShopConfiguration;

    public function revision(int $version): ConfigurationEvent;

    public function append(ConfigurationEvent $event): void;
}
