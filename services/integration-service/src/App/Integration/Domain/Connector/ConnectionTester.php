<?php
declare(strict_types=1);
namespace App\Integration\Domain\Connector;
interface ConnectionTester
{
    public function type(): string;
    /** @param array<string,string> $credentials */
    public function test(string $endpoint, array $credentials): bool;
}
