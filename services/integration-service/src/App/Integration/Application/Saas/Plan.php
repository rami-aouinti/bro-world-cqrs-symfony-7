<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

enum Plan: string
{
    case Starter = 'starter';
    case Professional = 'professional';
    case Enterprise = 'enterprise';

    public function monthlyPriceInCents(): int
    {
        return match ($this) {
            self::Starter => 4900,
            self::Professional => 14900,
            self::Enterprise => 49900,
        };
    }

    public function connectorLimit(): int
    {
        return match ($this) {
            self::Starter => 1,
            self::Professional => 5,
            self::Enterprise => 25,
        };
    }

    public function productLimit(): int
    {
        return match ($this) {
            self::Starter => 1000,
            self::Professional => 20000,
            self::Enterprise => 100000,
        };
    }

    public function permitsAnotherConnection(int $existingConnections): bool
    {
        if ($existingConnections < 0) {
            throw new \InvalidArgumentException('Connection count cannot be negative.');
        }

        return $existingConnections < $this->connectorLimit();
    }
}
