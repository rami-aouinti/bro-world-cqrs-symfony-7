<?php
declare(strict_types=1);
namespace App\Integration\Application;
final class JobPolicy
{
    public const MAX_ATTEMPTS=5;
    public static function delay(int $attempt): int { return min(900, 15 * (2 ** max(0,min(6,$attempt-1)))); }
    public static function operation(string $operation): string
    {
        if (!in_array($operation,['connection.probe','products.preview','products.stage','products.delta'],true)) throw new \InvalidArgumentException('Operation not implemented');
        return $operation;
    }
}
