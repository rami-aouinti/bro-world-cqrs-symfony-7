<?php
declare(strict_types=1);
namespace Tests;
use App\Integration\Application\ConnectorRegistry;
use PHPUnit\Framework\TestCase;
final class ConnectorRegistryTest extends TestCase
{
    public function testSupportedConnectorDefinitions(): void
    {
        $registry = new ConnectorRegistry();
        self::assertCount(6,$registry->all());
        self::assertTrue($registry->has('shopware'));
        self::assertFalse($registry->has('unknown'));
        foreach ($registry->all() as $definition) {
            self::assertNotEmpty($definition['capabilities']);
        }
    }
}
